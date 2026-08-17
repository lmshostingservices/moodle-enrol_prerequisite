<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Tests for prerequisite gate staff exemption.
 *
 * @package    enrol_prerequisite
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_prerequisite;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests that staff are never suspended by a prerequisite gate.
 *
 * @covers \enrol_prerequisite\observer
 */
final class observer_test extends \advanced_testcase {

    /** @var \stdClass Prerequisite course. */
    protected $prereq;

    /** @var \stdClass Gated target course. */
    protected $target;

    /**
     * Create a prerequisite gate between two fresh courses.
     */
    protected function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $this->prereq = $generator->create_course(['enablecompletion' => 1]);
        $this->target = $generator->create_course(['enablecompletion' => 1]);

        $DB->insert_record('enrol_prerequisite_gates', (object)[
            'prerequisiteid' => $this->prereq->id,
            'targetcourseid' => $this->target->id,
            'gatedmethods' => null,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        observer::reset_exempt_cache();
    }

    /**
     * Enrol a user in the gated course and return their enrolment status.
     *
     * @param int $userid User ID
     * @return int ENROL_USER_ACTIVE or ENROL_USER_SUSPENDED
     */
    protected function sync_and_get_status(int $userid): int {
        global $DB;

        observer::reset_exempt_cache();
        observer::sync_course_enrolments($this->target->id);

        return (int)$DB->get_field_sql(
            "SELECT ue.status
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
              WHERE ue.userid = :userid AND e.courseid = :courseid",
            ['userid' => $userid, 'courseid' => $this->target->id]
        );
    }

    /**
     * A learner who has not completed the prerequisite is suspended.
     */
    public function test_student_is_gated(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, 'student');

        $this->assertFalse(observer::is_exempt($user->id, $this->target->id));
        $this->assertEquals(ENROL_USER_SUSPENDED, $this->sync_and_get_status($user->id));
    }

    /**
     * An editing teacher is never gated.
     */
    public function test_editing_teacher_is_exempt(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, 'editingteacher');

        $this->assertTrue(observer::is_exempt($user->id, $this->target->id));
        $this->assertEquals(ENROL_USER_ACTIVE, $this->sync_and_get_status($user->id));
    }

    /**
     * A non-editing teacher is never gated, even though the role does not hold
     * moodle/course:update. This is the "Assessor" case: a capability-only
     * bypass on moodle/course:update would wrongly suspend these users.
     */
    public function test_non_editing_teacher_is_exempt(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, 'teacher');

        $context = \context_course::instance($this->target->id);
        $this->assertFalse(has_capability('moodle/course:update', $context, $user->id));
        $this->assertTrue(observer::is_exempt($user->id, $this->target->id));
        $this->assertEquals(ENROL_USER_ACTIVE, $this->sync_and_get_status($user->id));
    }

    /**
     * A custom role renamed from a stock one keeps its bypass, because the
     * bypass follows the archetype and not the shortname.
     */
    public function test_renamed_custom_role_is_exempt(): void {
        global $DB;

        // Rename "teacher" to "assessor", as a site might for an RTO.
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'teacher'], MUST_EXIST);
        $DB->set_field('role', 'shortname', 'assessor', ['id' => $roleid]);
        $DB->set_field('role', 'name', 'Assessor', ['id' => $roleid]);

        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, $roleid);

        $this->assertTrue(observer::is_exempt($user->id, $this->target->id));
        $this->assertEquals(ENROL_USER_ACTIVE, $this->sync_and_get_status($user->id));
    }

    /**
     * A custom role with no archetype inherits nothing, so it is gated until
     * an administrator ticks it in the bypass roles setting.
     */
    public function test_archetypeless_custom_role_needs_explicit_ticking(): void {
        $roleid = $this->getDataGenerator()->create_role([
            'shortname' => 'sitecoordinator',
            'name' => 'Site Coordinator',
            'archetype' => '',
        ]);
        set_role_contextlevels($roleid, [CONTEXT_COURSE]);

        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, $roleid);

        $this->assertFalse(observer::is_exempt($user->id, $this->target->id));

        set_config('bypassroles', $roleid, 'enrol_prerequisite');
        observer::reset_exempt_cache();

        $this->assertTrue(observer::is_exempt($user->id, $this->target->id));
        $this->assertEquals(ENROL_USER_ACTIVE, $this->sync_and_get_status($user->id));
    }

    /**
     * Site administrators are never gated.
     */
    public function test_site_admin_is_exempt(): void {
        $admin = get_admin();
        $this->getDataGenerator()->enrol_user($admin->id, $this->target->id, 'student');

        $this->assertTrue(observer::is_exempt($admin->id, $this->target->id));
        $this->assertEquals(ENROL_USER_ACTIVE, $this->sync_and_get_status($admin->id));
    }

    /**
     * Staff suspended by an earlier release are restored on the next sync.
     */
    public function test_wrongly_suspended_staff_are_reactivated(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, 'editingteacher');

        // Simulate the damage done before the bypass existed.
        $sql = "SELECT ue.id
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.userid = :userid AND e.courseid = :courseid";
        $ueid = $DB->get_field_sql($sql, ['userid' => $user->id, 'courseid' => $this->target->id]);
        $DB->set_field('user_enrolments', 'status', ENROL_USER_SUSPENDED, ['id' => $ueid]);

        set_config('bypassreactivate', 1, 'enrol_prerequisite');

        $this->assertEquals(ENROL_USER_ACTIVE, $this->sync_and_get_status($user->id));
    }

    /**
     * Reactivation can be turned off for sites that suspend staff by hand.
     */
    public function test_reactivation_can_be_disabled(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, 'editingteacher');

        $sql = "SELECT ue.id
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.userid = :userid AND e.courseid = :courseid";
        $ueid = $DB->get_field_sql($sql, ['userid' => $user->id, 'courseid' => $this->target->id]);
        $DB->set_field('user_enrolments', 'status', ENROL_USER_SUSPENDED, ['id' => $ueid]);

        set_config('bypassreactivate', 0, 'enrol_prerequisite');

        // Still exempt, so never re-suspended, but not resurrected either.
        $this->assertEquals(ENROL_USER_SUSPENDED, $this->sync_and_get_status($user->id));
    }

    /**
     * The master switch restores the previous gate-everyone behaviour.
     */
    public function test_bypass_can_be_disabled_entirely(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, 'editingteacher');

        set_config('bypassenabled', 0, 'enrol_prerequisite');
        observer::reset_exempt_cache();

        $this->assertFalse(observer::is_exempt($user->id, $this->target->id));
        $this->assertEquals(ENROL_USER_SUSPENDED, $this->sync_and_get_status($user->id));
    }

    /**
     * Completing the prerequisite activates a gated learner as before.
     */
    public function test_completion_activates_learner(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $this->target->id, 'student');
        $this->getDataGenerator()->enrol_user($user->id, $this->prereq->id, 'student');

        $this->assertEquals(ENROL_USER_SUSPENDED, $this->sync_and_get_status($user->id));

        $completion = new \completion_completion(['userid' => $user->id, 'course' => $this->prereq->id]);
        $completion->mark_complete(time());

        $this->assertEquals(ENROL_USER_ACTIVE, $this->sync_and_get_status($user->id));
    }
}

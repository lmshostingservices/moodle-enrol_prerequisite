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

namespace enrol_prerequisite;

/**
 * Tests for the learner notice on gated courses.
 *
 * @package    enrol_prerequisite
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_prerequisite\hook_callbacks
 * @covers     \enrol_prerequisite\observer
 */
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * A suspended learner is told which course to complete; others see nothing.
     */
    public function test_pending_notice(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $prereq = $gen->create_course(['fullname' => 'Workplace safety basics', 'enablecompletion' => 1]);
        $target = $gen->create_course();
        $learner = $gen->create_user();
        $gen->enrol_user($learner->id, $target->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $DB->insert_record('enrol_prerequisite_gates', (object)['prerequisiteid' => $prereq->id,
            'targetcourseid' => $target->id, 'gatedmethods' => null, 'timecreated' => time(), 'timemodified' => time()]);

        $this->setUser($learner);
        $PAGE->set_course($target);
        $PAGE->set_pagetype('enrol-index');
        $this->assertStringContainsString('Workplace safety basics', hook_callbacks::pending_notice());

        $DB->insert_record('course_completions', (object)['userid' => $learner->id, 'course' => $prereq->id,
            'timeenrolled' => time(), 'timestarted' => time(), 'timecompleted' => time(), 'reaggregate' => 0]);
        $this->assertSame('', hook_callbacks::pending_notice());
    }

    /**
     * A teacher enrolled into a gated course is not left suspended.
     *
     * Moodle assigns the role after the enrolment event, so the gate first sees a learner.
     */
    public function test_teacher_enrolled_into_gated_course_stays_active(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $prereq = $gen->create_course(['enablecompletion' => 1]);
        $target = $gen->create_course();
        $DB->insert_record('enrol_prerequisite_gates', (object)['prerequisiteid' => $prereq->id,
            'targetcourseid' => $target->id, 'gatedmethods' => null, 'timecreated' => time(), 'timemodified' => time()]);
        $teacher = $gen->create_user();
        $learner = $gen->create_user();
        $gen->enrol_user($teacher->id, $target->id, 'teacher');
        $gen->enrol_user($learner->id, $target->id, 'student');

        $status = fn($userid) => (int)$DB->get_field_sql('SELECT ue.status FROM {user_enrolments} ue
            JOIN {enrol} e ON e.id = ue.enrolid WHERE e.courseid = ? AND ue.userid = ?', [$target->id, $userid]);
        $this->assertSame(ENROL_USER_ACTIVE, $status($teacher->id));
        $this->assertSame(ENROL_USER_SUSPENDED, $status($learner->id));
    }
}

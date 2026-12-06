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

use moodle_url;

/**
 * Hook callbacks for enrol_prerequisite.
 *
 * @package    enrol_prerequisite
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Tell a learner held back by a gate which course to finish first.
     *
     * @param \core\hook\output\before_http_headers $hook
     * @return void
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        self::add_pending_notice();
    }

    /**
     * Queue the notice for the current page, when it applies.
     *
     * @return void
     */
    public static function add_pending_notice(): void {
        $html = self::pending_notice();
        if ($html !== '') {
            \core\notification::info($html);
        }
    }

    /**
     * The notice for the current page, or '' when it does not apply.
     *
     * Shown on the course and enrolment pages of a gated course to a learner whose
     * enrolment is suspended because a prerequisite is not complete yet.
     *
     * @return string HTML
     */
    public static function pending_notice(): string {
        global $CFG, $PAGE, $USER, $DB;
        require_once($CFG->dirroot . '/enrol/prerequisite/lib.php');

        if (
            during_initial_install() || !isloggedin() || isguestuser() || empty($PAGE->course->id)
                || $PAGE->course->id == SITEID
        ) {
            return '';
        }
        $pagetype = (string)$PAGE->pagetype;
        if (strpos($pagetype, 'enrol-index') !== 0 && strpos($pagetype, 'course-view') !== 0) {
            return '';
        }
        $courseid = (int)$PAGE->course->id;
        $gates = $DB->get_records('enrol_prerequisite_gates', ['targetcourseid' => $courseid]);
        if (!$gates) {
            return '';
        }
        $suspended = $DB->record_exists_sql(
            "SELECT 1
               FROM {user_enrolments} ue
               JOIN {enrol} e ON e.id = ue.enrolid
              WHERE e.courseid = :courseid AND ue.userid = :userid AND ue.status = :suspended",
            ['courseid' => $courseid, 'userid' => $USER->id, 'suspended' => ENROL_USER_SUSPENDED]
        );
        if (!$suspended || \enrol_prerequisite_user_meets_prereqs($courseid, (int)$USER->id)) {
            return '';
        }

        $items = [];
        foreach ($gates as $gate) {
            $done = $DB->get_field(
                'course_completions',
                'timecompleted',
                ['userid' => $USER->id, 'course' => $gate->prerequisiteid]
            );
            if (!empty($done)) {
                continue;
            }
            $name = $DB->get_field('course', 'fullname', ['id' => $gate->prerequisiteid]);
            if ($name === false) {
                continue;
            }
            $items[] = \html_writer::link(
                new moodle_url('/course/view.php', ['id' => $gate->prerequisiteid]),
                format_string($name, true, ['context' => \context_course::instance($gate->prerequisiteid)])
            );
        }
        if (!$items) {
            return '';
        }
        $mode = observer::get_unlock_mode($courseid) === 'any' ? 'pendingnotice_any' : 'pendingnotice_all';
        return \html_writer::tag('p', get_string($mode, 'enrol_prerequisite'), ['class' => 'mb-2'])
            . \html_writer::alist($items, ['class' => 'mb-0']);
    }
}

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
 * Manage enrolments page for the Course Prerequisite enrolment plugin.
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/enrol/locallib.php');

$enrolid = required_param('enrolid', PARAM_INT);

$instance = $DB->get_record('enrol', ['id' => $enrolid, 'enrol' => 'prerequisite'], '*', MUST_EXIST);
$course = $DB->get_record('course', ['id' => $instance->courseid], '*', MUST_EXIST);
$context = context_course::instance($course->id);

require_login($course);
require_capability('enrol/prerequisite:manage', $context);

$PAGE->set_url('/enrol/prerequisite/manage.php', ['enrolid' => $instance->id]);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('pluginname', 'enrol_prerequisite'));
$PAGE->set_heading($course->fullname);

$plugin = enrol_get_plugin('prerequisite');

// Process actions.
$action = optional_param('action', '', PARAM_ALPHA);
$userid = optional_param('userid', 0, PARAM_INT);

if ($action && $userid && confirm_sesskey()) {
    switch ($action) {
        case 'activate':
            // Manually activate an enrolment.
            $ue = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
            if ($ue && $ue->status == ENROL_USER_SUSPENDED) {
                $plugin->activate_enrolment($instance, $userid);
                redirect($PAGE->url, get_string('changessaved'));
            }
            break;
        case 'suspend':
            // Manually suspend an enrolment.
            $ue = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
            if ($ue && $ue->status == ENROL_USER_ACTIVE) {
                $ue->status = ENROL_USER_SUSPENDED;
                $ue->timemodified = time();
                $DB->update_record('user_enrolments', $ue);
                redirect($PAGE->url, get_string('changessaved'));
            }
            break;
    }
}

// Get enrolled users.
$sql = "SELECT u.*, ue.status, ue.timestart, ue.timeend, ue.timecreated as enroltime
          FROM {user_enrolments} ue
          JOIN {user} u ON u.id = ue.userid
         WHERE ue.enrolid = :enrolid
      ORDER BY u.lastname, u.firstname";

$users = $DB->get_records_sql($sql, ['enrolid' => $instance->id]);

// Get prerequisite course info.
$prerequisite = null;
if (!empty($instance->customint1)) {
    $prerequisite = $DB->get_record('course', ['id' => $instance->customint1], 'id, fullname, shortname');
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'enrol_prerequisite'));

// Show prerequisite info.
if ($prerequisite) {
    echo html_writer::tag('p', html_writer::tag('strong', get_string('prerequisitecourse', 'enrol_prerequisite') . ': ') .
        html_writer::link(new moodle_url('/course/view.php', ['id' => $prerequisite->id]), format_string($prerequisite->fullname)));
}

// Display users table.
if (empty($users)) {
    echo $OUTPUT->notification(get_string('nousersenrolled', 'enrol'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('user'),
        get_string('email'),
        get_string('status'),
        get_string('prerequisitecourse', 'enrol_prerequisite'),
        get_string('actions'),
    ];
    $table->attributes['class'] = 'generaltable';

    foreach ($users as $user) {
        // Check if user completed prerequisite.
        $completioninfo = '-';
        if ($prerequisite) {
            $completion = $DB->get_record('course_completions', [
                'userid' => $user->id,
                'course' => $prerequisite->id,
            ]);
            if ($completion && !empty($completion->timecompleted)) {
                $completioninfo = html_writer::tag(
                    'span',
                    get_string('completed', 'completion') . ' ('
                        . userdate($completion->timecompleted, get_string('strftimedatetime', 'langconfig')) . ')',
                    ['class' => 'badge text-bg-success']
                );
            } else {
                $completioninfo = html_writer::tag(
                    'span',
                    get_string('notcompleted', 'completion'),
                    ['class' => 'badge text-bg-warning']
                );
            }
        }

        // Status.
        if ($user->status == ENROL_USER_ACTIVE) {
            $statusbadge = html_writer::tag('span', get_string('active'), ['class' => 'badge text-bg-success']);
        } else {
            $statusbadge = html_writer::tag('span', get_string('suspended'), ['class' => 'badge text-bg-secondary']);
        }

        // Actions.
        $actions = [];
        if ($user->status == ENROL_USER_SUSPENDED) {
            $activateurl = new moodle_url($PAGE->url, ['action' => 'activate', 'userid' => $user->id, 'sesskey' => sesskey()]);
            $actions[] = html_writer::link(
                $activateurl,
                get_string('activate', 'enrol_prerequisite'),
                ['class' => 'btn btn-sm btn-primary']
            );
        } else {
            $suspendurl = new moodle_url($PAGE->url, ['action' => 'suspend', 'userid' => $user->id, 'sesskey' => sesskey()]);
            $actions[] = html_writer::link($suspendurl, get_string('suspend', 'enrol'), ['class' => 'btn btn-sm btn-secondary']);
        }

        $table->data[] = [
            fullname($user),
            $user->email,
            $statusbadge,
            $completioninfo,
            implode(' ', $actions),
        ];
    }

    echo html_writer::table($table);
}

// Back button.
$backurl = new moodle_url('/enrol/instances.php', ['id' => $course->id]);
echo $OUTPUT->single_button($backurl, get_string('back'));

echo $OUTPUT->footer();

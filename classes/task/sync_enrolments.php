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
 * Scheduled task to sync prerequisite gate enrolments.
 *
 * This task ensures all gated enrolments are in the correct state:
 * - Suspended if prerequisite not completed
 * - Active if prerequisite completed
 *
 * Handles edge cases where events may have been missed (server issues,
 * LTI imports, CLI completions, etc.)
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_prerequisite\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Sync enrolments scheduled task.
 */
class sync_enrolments extends \core\task\scheduled_task {

    /**
     * Get the name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('syncenrolments', 'enrol_prerequisite');
    }

    /**
     * Execute the task.
     */
    public function execute() {
        global $DB;

        mtrace('Starting prerequisite gate enrolment sync...');

        // Get all unique target courses with gates.
        $targets = $DB->get_records_sql(
            "SELECT DISTINCT targetcourseid FROM {enrol_prerequisite_gates}"
        );

        if (empty($targets)) {
            mtrace('No prerequisite gates configured.');
            return;
        }

        $count = count($targets);
        mtrace("Found {$count} gated courses to sync.");

        foreach ($targets as $target) {
            try {
                \enrol_prerequisite\observer::sync_course_enrolments($target->targetcourseid);
                mtrace("  Synced course {$target->targetcourseid}");
            } catch (\Exception $e) {
                mtrace("  ERROR syncing course {$target->targetcourseid}: " . $e->getMessage());
            }
        }

        mtrace('Prerequisite gate sync complete.');
    }
}

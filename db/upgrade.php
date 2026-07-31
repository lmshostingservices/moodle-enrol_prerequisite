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
 * Course Prerequisite enrolment plugin upgrade script.
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade the enrol_prerequisite plugin.
 *
 * @param int $oldversion The old version of the plugin.
 * @return bool
 */
function xmldb_enrol_prerequisite_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    // Upgrade to v2.0.0 - Complete architecture change to gatekeeper model.
    if ($oldversion < 2025120310) {
        // Create the new gates table if it doesn't exist.
        $table = new xmldb_table('enrol_prerequisite_gates');
        
        if (!$dbman->table_exists($table)) {
            // Define table structure.
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('prerequisiteid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('targetcourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('gatedmethods', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            
            // Add keys.
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('fk_prerequisiteid', XMLDB_KEY_FOREIGN, ['prerequisiteid'], 'course', ['id']);
            $table->add_key('fk_targetcourseid', XMLDB_KEY_FOREIGN, ['targetcourseid'], 'course', ['id']);
            
            // Add indexes.
            $table->add_index('prereq_target', XMLDB_INDEX_UNIQUE, ['prerequisiteid', 'targetcourseid']);
            
            $dbman->create_table($table);
        }
        
        upgrade_plugin_savepoint(true, 2025120310, 'enrol', 'prerequisite');
    }

    // Upgrade to v2.2.0 - Sync existing prerequisite instances to gates table.
    // This ensures manual/cohort/self enrolments are properly gated.
    if ($oldversion < 2025121901) {
        // Find all prerequisite enrol instances that have a prerequisite course set.
        $instances = $DB->get_records_select('enrol', 
            "enrol = 'prerequisite' AND customint1 IS NOT NULL AND customint1 > 0"
        );
        
        $now = time();
        foreach ($instances as $instance) {
            // Check if gate already exists.
            $exists = $DB->record_exists('enrol_prerequisite_gates', [
                'prerequisiteid' => $instance->customint1,
                'targetcourseid' => $instance->courseid,
            ]);
            
            if (!$exists) {
                // Create gate entry to enable gatekeeper for this course.
                $gate = new stdClass();
                $gate->prerequisiteid = $instance->customint1;
                $gate->targetcourseid = $instance->courseid;
                $gate->gatedmethods = json_encode(['cohort', 'manual', 'self', 'meta']);
                $gate->timecreated = $now;
                $gate->timemodified = $now;
                $DB->insert_record('enrol_prerequisite_gates', $gate);
            }
        }
        
        upgrade_plugin_savepoint(true, 2025121901, 'enrol', 'prerequisite');
    }

    if ($oldversion < 202603230901) {
        $table = new xmldb_table('enrol_prerequisite_config');

        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('targetcourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('unlockmode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'all');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('fk_targetcourseid', XMLDB_KEY_FOREIGN_UNIQUE, ['targetcourseid'], 'course', ['id']);

            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 202603230901, 'enrol', 'prerequisite');
    }

    if ($oldversion < 202603230902) {
        // v2.5.1: FIX foreign key / index collision on enrol_prerequisite_config.
        // If the table was partially created in v2.5.0, drop and recreate cleanly.
        $table = new xmldb_table('enrol_prerequisite_config');
        if ($dbman->table_exists($table)) {
            // Check if the table has a conflicting index — if so, drop the index.
            $index = new xmldb_index('target_unique', XMLDB_INDEX_UNIQUE, ['targetcourseid']);
            if ($dbman->index_exists($table, $index)) {
                $dbman->drop_index($table, $index);
            }
        }
        upgrade_plugin_savepoint(true, 202603230902, 'enrol', 'prerequisite');
    }

    if ($oldversion < 202603230903) {
        // v2.5.2: BUMP — clean release. No DB changes.
        upgrade_plugin_savepoint(true, 202603230903, 'enrol', 'prerequisite');
    }

    if ($oldversion < 202603230904) {
        // v2.5.3: UI — larger target courses multi-select box. No DB changes.
        upgrade_plugin_savepoint(true, 202603230904, 'enrol', 'prerequisite');
    }

    if ($oldversion < 202603230905) {
        // v2.5.4: BUMP — clean release. No DB changes.
        upgrade_plugin_savepoint(true, 202603230905, 'enrol', 'prerequisite');
    }

    if ($oldversion < 2026040300126) {
        // v2.5.5: Remove debugging() calls from observer.php.
        // debugging() writes to the PHP error log on every cohort sync event regardless of
        // the debug level flag, causing spurious entries in Moodle error logs. The enrolment
        // suspension and activation behaviour is correct and unchanged — only the log noise
        // is removed. No DB schema changes.
        upgrade_plugin_savepoint(true, 2026040300126, 'enrol', 'prerequisite');
    }

    return true;
}

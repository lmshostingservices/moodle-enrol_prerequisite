<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_enrol_prerequisite_upgrade($oldversion) {
    if ($oldversion < 2026040300) {
        upgrade_plugin_savepoint(true, 2026040300, 'enrol', 'prerequisite');
    }
    return true;
}

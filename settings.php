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
 * Course Prerequisite enrolment plugin settings.
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Add the "Manage prerequisite gates" admin page.
$ADMIN->add('enrolments', new admin_externalpage(
    'enrol_prerequisite_gates',
    get_string('managegates', 'enrol_prerequisite'),
    new moodle_url('/enrol/prerequisite/gates.php'),
    'moodle/site:config'
));

if ($hassiteconfig) {
    // Check if Central Config plugin is installed (provides site-wide credentials).
    $centralconfiginstalled = file_exists($CFG->dirroot . '/local/aiconfig/version.php');

    // API Credentials heading.
    $settings->add(new admin_setting_heading(
        'enrol_prerequisite/apicredentials',
        get_string('apicredentials', 'enrol_prerequisite'),
        get_string('apicredentials_desc', 'enrol_prerequisite')
    ));

    // Site ID (fallback if Central Config not installed).
    $settings->add(new admin_setting_configtext(
        'enrol_prerequisite/siteid',
        get_string('siteid', 'enrol_prerequisite'),
        get_string(
            'siteid_desc',
            'enrol_prerequisite'
        ) . ($centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'enrol_prerequisite') : ''
        ),
        '',
        PARAM_TEXT
    ));

    // API Key (fallback if Central Config not installed).
    $settings->add(new admin_setting_configpasswordunmask(
        'enrol_prerequisite/apikey',
        get_string('apikey', 'enrol_prerequisite'),
        get_string(
            'apikey_desc',
            'enrol_prerequisite'
        ) . ($centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'enrol_prerequisite') : ''
        ),
        ''
    ));

    // General settings.
    $settings->add(new admin_setting_heading(
        'enrol_prerequisite/settings',
        '',
        get_string('pluginname_desc', 'enrol_prerequisite')
    ));

    // Link to manage gates page.
    $settings->add(new admin_setting_heading(
        'enrol_prerequisite/gates_link',
        get_string('managegates', 'enrol_prerequisite'),
        '<a href="' . (new moodle_url('/enrol/prerequisite/gates.php'))->out() . '" class="btn btn-primary">' .
        get_string('managegates', 'enrol_prerequisite') . '</a><br><br>' .
        get_string('managegates_desc', 'enrol_prerequisite')
    ));

    // Staff bypass settings.
    $settings->add(new admin_setting_heading(
        'enrol_prerequisite/staffbypass',
        get_string('staffbypass', 'enrol_prerequisite'),
        get_string('staffbypass_desc', 'enrol_prerequisite')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'enrol_prerequisite/bypassenabled',
        get_string('bypassenabled', 'enrol_prerequisite'),
        get_string('bypassenabled_desc', 'enrol_prerequisite', 'enrol/prerequisite:bypassgate'),
        1
    ));

    // Lists every role on the site, including custom ones such as Trainer and Assessor.
    // Defaults come from the teaching archetypes, so a fresh install is safe anywhere.
    if (!during_initial_install()) {
        $settings->add(new admin_setting_pickroles(
            'enrol_prerequisite/bypassroles',
            get_string('bypassroles', 'enrol_prerequisite'),
            get_string('bypassroles_desc', 'enrol_prerequisite'),
            [
                'manager' => 1,
                'coursecreator' => 1,
                'editingteacher' => 1,
                'teacher' => 1,
            ]
        ));
    }

    $settings->add(new admin_setting_configcheckbox(
        'enrol_prerequisite/bypassreactivate',
        get_string('bypassreactivate', 'enrol_prerequisite'),
        get_string('bypassreactivate_desc', 'enrol_prerequisite'),
        1
    ));

    // Default role.
    if (!during_initial_install()) {
        $options = get_default_enrol_roles(context_system::instance());
        $student = get_archetype_roles('student');
        $student = reset($student);
        $settings->add(new admin_setting_configselect(
            'enrol_prerequisite/roleid',
            get_string('defaultrole', 'enrol_prerequisite'),
            get_string('defaultrole_desc', 'enrol_prerequisite'),
            $student->id ?? 0,
            $options
        ));
    }

    // Default enrolment duration.
    $settings->add(new admin_setting_configduration(
        'enrol_prerequisite/enrolperiod',
        get_string('enrolperiod', 'enrol_prerequisite'),
        get_string('enrolperiod_help', 'enrol_prerequisite'),
        0
    ));

    // Email notification settings heading.
    $settings->add(new admin_setting_heading(
        'enrol_prerequisite/email_settings',
        get_string('emailsettings', 'enrol_prerequisite'),
        get_string('emailsettings_desc', 'enrol_prerequisite')
    ));

    // Send welcome message.
    $settings->add(new admin_setting_configcheckbox(
        'enrol_prerequisite/sendcoursewelcomemessage',
        get_string('sendcoursewelcomemessage', 'enrol_prerequisite'),
        get_string('sendcoursewelcomemessage_help', 'enrol_prerequisite'),
        0
    ));

    // Include company branding.
    $settings->add(new admin_setting_configcheckbox(
        'enrol_prerequisite/includebranding',
        get_string('includebranding', 'enrol_prerequisite'),
        get_string('includebranding_help', 'enrol_prerequisite'),
        1
    ));

    // Email subject.
    $settings->add(new admin_setting_configtext(
        'enrol_prerequisite/emailsubject',
        get_string('emailsubject', 'enrol_prerequisite'),
        get_string('emailsubject_help', 'enrol_prerequisite'),
        get_string('emailsubject_default', 'enrol_prerequisite'),
        PARAM_TEXT
    ));

    // Custom welcome message.
    $settings->add(new admin_setting_configtextarea(
        'enrol_prerequisite/welcomemessage',
        get_string('welcomemessage', 'enrol_prerequisite'),
        get_string('welcomemessage_help', 'enrol_prerequisite'),
        get_string('welcomemessage_default', 'enrol_prerequisite')
    ));

    // Available placeholders description.
    $settings->add(new admin_setting_heading(
        'enrol_prerequisite/placeholders',
        get_string('availableplaceholders', 'enrol_prerequisite'),
        get_string('availableplaceholders_desc', 'enrol_prerequisite')
    ));

    // CC recipients.
    $settings->add(new admin_setting_configtext(
        'enrol_prerequisite/emailcc',
        get_string('emailcc', 'enrol_prerequisite'),
        get_string('emailcc_help', 'enrol_prerequisite'),
        '',
        PARAM_TEXT
    ));

    // BCC recipients.
    $settings->add(new admin_setting_configtext(
        'enrol_prerequisite/emailbcc',
        get_string('emailbcc', 'enrol_prerequisite'),
        get_string('emailbcc_help', 'enrol_prerequisite'),
        '',
        PARAM_TEXT
    ));

    // Attachment file.
    $settings->add(new admin_setting_configstoredfile(
        'enrol_prerequisite/emailattachment',
        get_string('emailattachment', 'enrol_prerequisite'),
        get_string('emailattachment_help', 'enrol_prerequisite'),
        'emailattachment',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.pdf', '.doc', '.docx', '.txt']]
    ));
}

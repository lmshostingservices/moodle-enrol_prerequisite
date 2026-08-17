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
 * Language strings for the Course Prerequisite enrolment plugin.
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Course Prerequisite';
$string['pluginname_desc'] = 'Course Prerequisite acts as a gatekeeper enrolment method: it suspends active enrolments from other methods (cohort sync, manual, self-enrolment) until one or more prerequisite courses are completed by the student. Suspended students cannot access course content or activities until they meet the prerequisite condition.

A single prerequisite course can gate any number of target courses simultaneously — for example, a Language, Literacy and Numeracy (LLN) assessment can gate 50 or more downstream unit courses, automatically activating each student\'s enrolments the moment they complete the LLN course. No cron delay — enrolments activate immediately when the prerequisite completion event fires.

Configuration is per course: administrators add a Course Prerequisite enrolment instance to a target course, select the required prerequisite course(s), and the plugin handles suspension and activation automatically. Students who are suspended see a clear message on the course page explaining why they cannot access it and which course(s) they must complete first.';

// Capabilities.
$string['prerequisite:config'] = 'Configure prerequisite enrolment instances';
$string['prerequisite:manage'] = 'Manage enrolled users';
$string['prerequisite:unenrol'] = 'Unenrol users from course';
$string['prerequisite:unenrolself'] = 'Unenrol self from course';

// Instance form.
$string['prerequisitecourse'] = 'Prerequisite course';
$string['prerequisitecourse_help'] = 'Select the course that must be completed before this enrolment becomes active. Users will be enrolled but suspended until they complete the selected course.';
$string['selectcourse'] = 'Select a course...';
$string['nocourses'] = 'No courses available';
$string['assignrole'] = 'Assign role';
$string['enrolperiod'] = 'Enrolment duration';
$string['enrolperiod_help'] = 'Length of time that the enrolment is valid, starting from when the user completes the prerequisite course. If disabled, the enrolment duration will be unlimited.';
$string['enrolstartdate'] = 'Start date';
$string['enrolstartdate_help'] = 'If enabled, users can only be enrolled from this date onwards.';
$string['enrolenddate'] = 'End date';
$string['enrolenddate_help'] = 'If enabled, users can only be enrolled until this date.';

// Status messages.
$string['status'] = 'Enable prerequisite enrolment';
$string['status_desc'] = 'Allow prerequisite enrolment method by default.';
$string['status_help'] = 'This setting determines whether users can be enrolled via prerequisite completion.';
$string['statusenabled'] = 'Enabled';
$string['statusdisabled'] = 'Disabled';

// User messages.
$string['enrolmentpending'] = 'Your enrolment in this course is pending. You must complete "{$a}" first.';
$string['enrolmentactivated'] = 'Congratulations! Your enrolment in "{$a}" has been activated.';
$string['prerequisitecompleted'] = 'You have completed the prerequisite course. Your enrolment is now active.';
$string['prerequisitenotmet'] = 'You have not yet completed the prerequisite course: {$a}';

// Admin settings.
$string['defaultrole'] = 'Default role assignment';
$string['defaultrole_desc'] = 'Select the role that should be assigned to users when their enrolment is activated.';
$string['sendcoursewelcomemessage'] = 'Send course welcome message';
$string['sendcoursewelcomemessage_help'] = 'When a user\'s enrolment is activated after completing the prerequisite, they will receive a welcome email.';

// Events.
$string['eventprerequisitemet'] = 'Prerequisite course completed';
$string['eventenrolmentactivated'] = 'Enrolment activated';

// Actions.
$string['activate'] = 'Activate';

// Errors.
$string['canntenrol'] = 'Enrolment is disabled or inactive';
$string['canntenrolearly'] = 'You cannot enrol yet; enrolment starts on {$a}.';
$string['canntenrollate'] = 'You cannot enrol any more, since enrolment ended on {$a}.';
$string['prerequisitenotconfigured'] = 'No prerequisite course has been configured.';
$string['samecourse'] = 'You cannot set the same course as a prerequisite.';

// Warnings.
$string['nocompletion'] = '(No completion tracking)';
$string['completionwarning'] = 'Some courses do not have completion tracking enabled. For the prerequisite to work, the selected course must have completion tracking enabled in its course settings.';

// Privacy.
$string['privacy:metadata'] = 'The Course Prerequisite enrolment plugin does not store any personal data. It uses standard Moodle enrolment records managed by Moodle core.';

// Task.
$string['syncenrolments'] = 'Synchronise prerequisite gate enrolments';

// Prerequisite Gates (Gatekeeper Architecture).
$string['managegates'] = 'Manage prerequisite gates';
$string['managegates_desc'] = 'Configure which courses act as prerequisites for other courses. When a user is enrolled in a gated course (via cohort sync, manual enrolment, etc.), their enrolment will be suspended until they complete the prerequisite.';
$string['addgate'] = 'Add prerequisite gate';
$string['existinggates'] = 'Existing prerequisite gates';
$string['nogates'] = 'No prerequisite gates configured. Add one above.';
$string['targetcourse'] = 'Target course';
$string['targetcourses'] = 'Target courses';
$string['targetcourseshelp'] = 'Select one or more courses that will require the prerequisite. Hold Ctrl/Cmd to select multiple.';
$string['prerequisitehelp'] = 'The course that must be completed before students can access the target courses.';
$string['gatedmethods'] = 'Gated enrolment methods';
$string['gatedmethodshelp'] = 'Select which enrolment methods should be gated. Uncheck all to gate ALL methods.';
$string['allmethods'] = 'All methods';
$string['gatedeleted'] = 'Prerequisite gate deleted.';
$string['gatesadded'] = '{$a} prerequisite gate(s) added.';
$string['confirmdelete'] = 'Are you sure you want to delete the prerequisite gate from "{$a->prerequisite}" to "{$a->target}"?';
$string['sync'] = 'Sync enrolments';
$string['syncall'] = 'Sync all gated courses';
$string['gatesynced'] = 'Enrolments synced for this gate.';
$string['allgatessynced'] = 'All gated course enrolments have been synced.';

// Unlock mode.
$string['unlockmode'] = 'Unlock mode';
$string['unlockmode_all'] = 'All required (AND)';
$string['unlockmode_any'] = 'Any one sufficient (OR)';
$string['unlockmode_help'] = 'Controls how multiple prerequisites are evaluated for a target course. "All required" means every prerequisite must be completed. "Any one sufficient" means completing just one prerequisite unlocks the course.';
$string['unlockmodeupdated'] = 'Unlock mode updated.';
$string['switchto'] = 'Switch to {$a}';

// Category filter.
$string['filterbycategory'] = 'Filter by category';
$string['filterbycategoryhelp'] = 'Select a category to filter the course lists below. This helps you find courses quickly.';
$string['allcategories'] = 'All categories';

// Email customization.
$string['emailsettings'] = 'Email notification settings';
$string['emailsettings_desc'] = 'Configure the welcome email sent to users when their enrolment is activated after completing the prerequisite course.';
$string['includebranding'] = 'Include company branding';
$string['includebranding_help'] = 'When enabled, the email will include your site logo and use your site\'s primary theme colour for headings. The logo is embedded as a URL that works across all email clients.';
$string['emailsubject'] = 'Email subject';
$string['emailsubject_help'] = 'The subject line for the welcome email. You can use placeholders like {coursename}, {firstname}, {sitename}.';
$string['emailsubject_default'] = 'Your enrolment in {coursename} is now active';
$string['welcomemessage'] = 'Welcome message';
$string['welcomemessage_help'] = 'Customise the welcome email message. Use the placeholders listed below to personalise the message for each recipient.';
$string['welcomemessage_default'] = 'Dear {firstname},

Congratulations! You have successfully completed the prerequisite course and your enrolment in {coursename} is now active.

You can access the course here: {courseurl}

Course Details:
- Course: {coursename}
- Category: {coursecategory}
- Enrolment Date: {enroldate}

If you have any questions, please contact your administrator.

Best regards,
{sitename}';
$string['availableplaceholders'] = 'Available placeholders';
$string['availableplaceholders_desc'] = '
<div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 10px 0;">
<p style="margin-bottom: 10px;"><strong>Click any placeholder to copy it to your clipboard:</strong></p>
<div style="display: flex; flex-wrap: wrap; gap: 8px;">
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{firstname}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{firstname}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{lastname}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{lastname}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{fullname}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{fullname}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{username}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{username}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{email}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{email}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{coursename}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{coursename}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{courseshortname}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{courseshortname}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{courseurl}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{courseurl}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{coursecategory}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{coursecategory}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{prerequisitename}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{prerequisitename}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{enroldate}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{enroldate}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{sitename}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{sitename}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{siteurl}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{siteurl}</code>
<code style="background: #e9ecef; padding: 4px 8px; border-radius: 4px; cursor: pointer;" onclick="navigator.clipboard.writeText(\'{supportemail}\'); this.style.background=\'#d4edda\'; setTimeout(() => this.style.background=\'#e9ecef\', 500);">{supportemail}</code>
</div>
</div>';
$string['emailcc'] = 'CC recipients';
$string['emailcc_help'] = 'Enter email addresses to receive a copy of the welcome email (e.g., manager or supervisor). Separate multiple addresses with commas. You can also use {manageremail} placeholder if user profiles have manager information.';
$string['emailbcc'] = 'BCC recipients';
$string['emailbcc_help'] = 'Enter email addresses to receive a blind copy of the welcome email. These recipients will not be visible to the student. Separate multiple addresses with commas.';
$string['emailattachment'] = 'Email attachment';
$string['emailattachment_help'] = 'Upload a file to attach to all welcome emails (e.g., student handbook, welcome pack, policy document). Maximum one file, allowed types: PDF, DOC, DOCX, TXT.';

// Date column.
$string['datecreated'] = 'Date created';

// API Credentials
$string['apicredentials'] = 'API Credentials';
$string['apicredentials_desc'] = 'Enter your AI Grader credentials to enable plugin unlock verification. These credentials are available from your AI Grader dashboard at lms-labs.com.';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'Your unique Site ID from the AI Grader dashboard.';
$string['apikey'] = 'API Key';
$string['apikey_desc'] = 'Your API Key from the AI Grader dashboard.';
$string['centralconfig_fallback'] = '(Fallback - Central Config takes priority if installed)';

// Staff bypass.
$string['prerequisite:bypassgate'] = 'Never be suspended by a prerequisite gate';
$string['staffbypass'] = 'Staff bypass';
$string['staffbypass_desc'] = 'Prerequisite gates are meant for learners. Staff are permanently enrolled in courses they will never complete, so gating them suspends their enrolment on every sync and they lose access to the course, the gradebook and their own students. These settings decide who is never gated.';
$string['bypassenabled'] = 'Exempt staff from gating';
$string['bypassenabled_desc'] = 'When enabled, site administrators, anyone who can edit the course, anyone holding the "{$a}" capability, and anyone in the roles ticked below are never suspended by a prerequisite gate. Leave this on unless you deliberately want to gate teaching staff.';
$string['bypassroles'] = 'Roles that are never gated';
$string['bypassroles_desc'] = 'Every role on this site is listed, including custom ones. Tick any role whose holders must never be suspended by a prerequisite gate, typically Trainer, Assessor, and any other staff role. This is checked in addition to the capability above, so it also covers non-editing roles (such as an Assessor built on the Non-editing teacher archetype) which do not hold moodle/course:update.';
$string['bypassreactivate'] = 'Reactivate wrongly gated staff';
$string['bypassreactivate_desc'] = 'When the sync finds an exempt user whose enrolment is suspended, set it back to active. This repairs staff who were suspended by a gate before the bypass existed. Turn this off if you suspend staff enrolments manually for other reasons and do not want them reactivated.';

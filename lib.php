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
 * Course Prerequisite enrolment plugin main library.
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Course Prerequisite enrolment plugin class.
 */
class enrol_prerequisite_plugin extends enrol_plugin {
    /**
     * Returns name of this enrol plugin.
     *
     * @return string
     */
    public function get_name() {
        return 'prerequisite';
    }

    /**
     * Returns localised name of enrol instance.
     *
     * @param stdClass $instance An enrol instance (or NULL for the plugin)
     * @return string
     */
    public function get_instance_name($instance) {
        global $DB;

        if (empty($instance->name)) {
            if (!empty($instance->customint1)) {
                $prerequisite = $DB->get_record('course', ['id' => $instance->customint1], 'id, fullname, shortname');
                if ($prerequisite) {
                    return get_string('pluginname', 'enrol_prerequisite') . ' (' . format_string($prerequisite->shortname) . ')';
                }
            }
            return get_string('pluginname', 'enrol_prerequisite');
        }
        return format_string($instance->name);
    }

    /**
     * Returns optional enrolment information icons.
     *
     * @param array $instances All enrol instances of this type in one course.
     * @return array of icons
     */
    public function get_info_icons(array $instances) {
        return [];
    }

    /**
     * Returns true if users can self-enrol.
     *
     * @param stdClass $instance Enrol instance
     * @return bool
     */
    public function allow_enrol(stdClass $instance) {
        return false; // Users cannot self-enrol, they must be enrolled by admin.
    }

    /**
     * Returns true if user can unenrol themselves.
     *
     * @param stdClass $instance Enrol instance
     * @return bool
     */
    public function allow_unenrol(stdClass $instance) {
        return true;
    }

    /**
     * Returns true if user can unenrol a specific user.
     *
     * @param stdClass $instance Enrol instance
     * @param stdClass $ue User enrolment record
     * @return bool
     */
    public function allow_unenrol_user(stdClass $instance, stdClass $ue) {
        return true;
    }

    /**
     * Returns true if editing enrolled user is allowed.
     *
     * @param stdClass $instance Enrol instance
     * @return bool
     */
    public function allow_manage(stdClass $instance) {
        return true;
    }

    /**
     * Returns true if we can add a new instance to this course.
     *
     * @param int $courseid Course ID
     * @return bool
     */
    public function can_add_instance($courseid) {
        $context = context_course::instance($courseid, MUST_EXIST);

        // Must have both the core enrolconfig capability AND our plugin's config capability.
        if (!has_capability('moodle/course:enrolconfig', $context)) {
            return false;
        }
        if (!has_capability('enrol/prerequisite:config', $context)) {
            return false;
        }

        return true;
    }

    /**
     * Returns true if this plugin uses the standard editing UI.
     *
     * This is required for the edit_instance_form method to be called.
     *
     * @return bool
     */
    public function use_standard_editing_ui() {
        return true;
    }

    /**
     * Returns true if user can delete enrol instance.
     *
     * @param stdClass $instance Enrol instance
     * @return bool
     */
    public function can_delete_instance($instance) {
        $context = context_course::instance($instance->courseid, MUST_EXIST);
        return has_capability('enrol/prerequisite:config', $context);
    }

    /**
     * Returns true if user can edit enrol instance.
     *
     * @param stdClass $instance Enrol instance
     * @return bool
     */
    public function can_edit_instance($instance) {
        $context = context_course::instance($instance->courseid, MUST_EXIST);
        return has_capability('enrol/prerequisite:config', $context);
    }

    /**
     * Returns true if user can hide/show enrol instance.
     *
     * @param stdClass $instance Enrol instance
     * @return bool
     */
    public function can_hide_show_instance($instance) {
        $context = context_course::instance($instance->courseid, MUST_EXIST);
        return has_capability('enrol/prerequisite:config', $context);
    }

    /**
     * Add new instance of enrol plugin.
     *
     * @param stdClass $course Course
     * @param array|null $fields Instance fields
     * @return int id of new instance, null if can not be created
     */
    public function add_instance($course, ?array $fields = null) {
        global $DB;

        // Set default values.
        if (empty($fields)) {
            $fields = [];
        }
        if (!isset($fields['status'])) {
            $fields['status'] = ENROL_INSTANCE_ENABLED;
        }
        if (!isset($fields['roleid'])) {
            $fields['roleid'] = $this->get_config('roleid', 0);
        }
        if (!isset($fields['enrolperiod'])) {
            $fields['enrolperiod'] = $this->get_config('enrolperiod', 0);
        }

        $instanceid = parent::add_instance($course, $fields);

        // Sync to gates table so observer can intercept manual/cohort/self enrolments.
        if ($instanceid && !empty($fields['customint1'])) {
            $this->sync_gate($course->id, $fields['customint1']);
        }

        return $instanceid;
    }

    /**
     * Update instance of enrol plugin.
     *
     * @param stdClass $instance Enrol instance
     * @param stdClass $data Form data
     * @return bool True on success
     */
    public function update_instance($instance, $data) {
        global $DB;

        $oldprerequisite = $instance->customint1;
        $result = parent::update_instance($instance, $data);

        // Sync to gates table.
        if ($result) {
            // Remove old gate if prerequisite changed.
            if ($oldprerequisite && $oldprerequisite != $data->customint1) {
                $DB->delete_records('enrol_prerequisite_gates', [
                    'prerequisiteid' => $oldprerequisite,
                    'targetcourseid' => $instance->courseid,
                ]);
            }

            // Add/update new gate.
            if (!empty($data->customint1)) {
                $this->sync_gate($instance->courseid, $data->customint1);
            }
        }

        return $result;
    }

    /**
     * Delete enrol plugin instance.
     *
     * @param stdClass $instance Enrol instance
     * @return void
     */
    public function delete_instance($instance) {
        global $DB;

        // Remove gate entry.
        if (!empty($instance->customint1)) {
            $DB->delete_records('enrol_prerequisite_gates', [
                'prerequisiteid' => $instance->customint1,
                'targetcourseid' => $instance->courseid,
            ]);
        }

        parent::delete_instance($instance);
    }

    /**
     * Sync a prerequisite gate entry.
     * Creates or updates the gate in enrol_prerequisite_gates table.
     *
     * @param int $targetcourseid Target course ID
     * @param int $prerequisiteid Prerequisite course ID
     */
    protected function sync_gate($targetcourseid, $prerequisiteid) {
        global $DB;

        $existing = $DB->get_record('enrol_prerequisite_gates', [
            'prerequisiteid' => $prerequisiteid,
            'targetcourseid' => $targetcourseid,
        ]);

        if (!$existing) {
            // Create new gate - gate all common enrolment methods.
            $gate = new \stdClass();
            $gate->prerequisiteid = $prerequisiteid;
            $gate->targetcourseid = $targetcourseid;
            $gate->gatedmethods = json_encode(['cohort', 'manual', 'self', 'meta']);
            $gate->timecreated = time();
            $gate->timemodified = time();
            $DB->insert_record('enrol_prerequisite_gates', $gate);
        } else {
            // Update existing gate timestamp.
            $existing->timemodified = time();
            $DB->update_record('enrol_prerequisite_gates', $existing);
        }
    }

    /**
     * Returns edit icons for the page with list of instances.
     *
     * @param stdClass $instance Enrol instance
     * @return array
     */
    public function get_action_icons(stdClass $instance) {
        global $OUTPUT;

        $context = context_course::instance($instance->courseid);
        $icons = [];

        if (has_capability('enrol/prerequisite:config', $context)) {
            $editlink = new moodle_url('/enrol/editinstance.php', [
                'courseid' => $instance->courseid,
                'id' => $instance->id,
                'type' => 'prerequisite',
            ]);
            $icons[] = $OUTPUT->action_icon(
                $editlink,
                new pix_icon('t/edit', get_string('edit'), 'core', ['class' => 'iconsmall'])
            );
        }

        if (has_capability('enrol/prerequisite:manage', $context)) {
            $managelink = new moodle_url('/enrol/prerequisite/manage.php', [
                'enrolid' => $instance->id,
            ]);
            $icons[] = $OUTPUT->action_icon(
                $managelink,
                new pix_icon('t/enrolusers', get_string('enrolusers', 'enrol'), 'core', ['class' => 'iconsmall'])
            );
        }

        return $icons;
    }

    /**
     * Returns link to page which may be used to add new instance of enrolment plugin.
     *
     * @param int $courseid Course ID
     * @return moodle_url|null
     */
    public function get_newinstance_link($courseid) {
        $context = context_course::instance($courseid, MUST_EXIST);

        if (!has_capability('enrol/prerequisite:config', $context)) {
            return null;
        }

        return new moodle_url('/enrol/editinstance.php', [
            'courseid' => $courseid,
            'type' => 'prerequisite',
        ]);
    }

    /**
     * Enrol a user into a course.
     *
     * For prerequisite enrolment, users are enrolled as SUSPENDED by default
     * until they complete the prerequisite course.
     *
     * @param stdClass $instance Enrol instance
     * @param int $userid User ID
     * @param int|null $roleid Role ID (null = default)
     * @param int $timestart Start time
     * @param int $timeend End time
     * @param int|null $status Status (null = suspended for prerequisite)
     * @param bool|null $recovergrades Recover grades
     * @return void
     */
    public function enrol_user(
        stdClass $instance,
        $userid,
        $roleid = null,
        $timestart = 0,
        $timeend = 0,
        $status = null,
        $recovergrades = null
    ) {
        global $DB;

        // Determine the status based on prerequisite completion.
        if ($status === null) {
            // Check if user has already completed the prerequisite course.
            if (!empty($instance->customint1)) {
                $completion = $DB->get_record('course_completions', [
                    'userid' => $userid,
                    'course' => $instance->customint1,
                ]);

                if ($completion && !empty($completion->timecompleted)) {
                    // User has already completed the prerequisite - enrol as active.
                    $status = ENROL_USER_ACTIVE;
                } else {
                    // User has not completed prerequisite - enrol as suspended.
                    $status = ENROL_USER_SUSPENDED;
                }
            } else {
                // No prerequisite configured - enrol as active.
                $status = ENROL_USER_ACTIVE;
            }
        }

        // Use default role if not specified.
        if ($roleid === null) {
            $roleid = $instance->roleid;
        }

        parent::enrol_user($instance, $userid, $roleid, $timestart, $timeend, $status, $recovergrades);
    }

    /**
     * Activate a suspended enrolment after prerequisite is completed.
     *
     * @param stdClass $instance Enrol instance
     * @param int $userid User ID
     * @return bool True on success
     */
    public function activate_enrolment($instance, $userid) {
        global $DB;

        // Get the user enrolment record.
        $ue = $DB->get_record('user_enrolments', [
            'enrolid' => $instance->id,
            'userid' => $userid,
        ]);

        if (!$ue) {
            return false;
        }

        // Only activate if currently suspended.
        if ($ue->status != ENROL_USER_SUSPENDED) {
            return true; // Already active.
        }

        // Update the status to active.
        $ue->status = ENROL_USER_ACTIVE;
        $ue->timemodified = time();
        $DB->update_record('user_enrolments', $ue);

        // Get course for cache invalidation and notifications.
        $course = $DB->get_record('course', ['id' => $instance->courseid], '*', MUST_EXIST);

        // Mark user as enrolled (invalidate caches).
        $this->invalidate_user_cache($course->id, $userid);

        // Send notification to user if configured.
        if ($this->get_config('sendcoursewelcomemessage', 0)) {
            $this->send_activation_message($instance, $userid, $course);
        }

        return true;
    }

    /**
     * Invalidate user enrolment cache.
     *
     * @param int $courseid Course ID
     * @param int $userid User ID
     */
    protected function invalidate_user_cache($courseid, $userid) {
        // Invalidate all caches for this user in this course.
        cache_helper::invalidate_by_definition('core', 'coursecontacts', [], [$courseid]);
        cache_helper::invalidate_by_definition('core', 'groupdata', [], [$courseid]);

        // Mark user access cache as dirty.
        mark_user_dirty($userid);
    }

    /**
     * Send activation message to user.
     *
     * @param stdClass $instance Enrol instance
     * @param int $userid User ID
     * @param stdClass $course Course object
     */
    protected function send_activation_message($instance, $userid, $course) {
        global $DB, $CFG, $SITE;

        $user = $DB->get_record('user', ['id' => $userid]);
        if (!$user) {
            return;
        }

        // Build placeholder values.
        $coursecontext = context_course::instance($course->id);
        $category = $DB->get_record('course_categories', ['id' => $course->category]);

        // Get prerequisite course name if available.
        $prerequisitename = '';
        if (!empty($instance->customint1)) {
            $prereqcourse = $DB->get_record('course', ['id' => $instance->customint1]);
            if ($prereqcourse) {
                $prerequisitename = format_string($prereqcourse->fullname, true);
            }
        }

        $placeholders = [
            '{firstname}' => $user->firstname,
            '{lastname}' => $user->lastname,
            '{fullname}' => fullname($user),
            '{username}' => $user->username,
            '{email}' => $user->email,
            '{coursename}' => format_string($course->fullname, true, ['context' => $coursecontext]),
            '{courseshortname}' => format_string($course->shortname, true, ['context' => $coursecontext]),
            '{courseurl}' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            '{coursecategory}' => $category ? format_string($category->name, true) : '',
            '{prerequisitename}' => $prerequisitename,
            '{enroldate}' => userdate(time(), get_string('strftimedatefullshort', 'langconfig')),
            '{sitename}' => format_string($SITE->fullname, true),
            '{siteurl}' => $CFG->wwwroot,
            '{supportemail}' => $CFG->supportemail ?? $CFG->noreplyaddress,
        ];

        // Get custom message or use default.
        $messagetemplate = $this->get_config('welcomemessage', get_string('welcomemessage_default', 'enrol_prerequisite'));
        $subjecttemplate = $this->get_config('emailsubject', get_string('emailsubject_default', 'enrol_prerequisite'));

        // Replace placeholders.
        $messagetext = str_replace(array_keys($placeholders), array_values($placeholders), $messagetemplate);
        $subject = str_replace(array_keys($placeholders), array_values($placeholders), $subjecttemplate);

        // Convert to HTML.
        $messagehtml = nl2br(s($messagetext));

        // Apply branding if enabled.
        if ($this->get_config('includebranding', 1)) {
            $messagehtml = $this->apply_email_branding($messagehtml, $course);
        }

        // Create and send the message.
        $message = new \core\message\message();
        $message->component = 'enrol_prerequisite';
        $message->name = 'enrolment_activated';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $subject;
        $message->fullmessage = $messagetext;
        $message->fullmessageformat = FORMAT_HTML;
        $message->fullmessagehtml = $messagehtml;
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
        $message->contexturlname = format_string($course->fullname, true, ['context' => $coursecontext]);

        // Handle attachment if configured.
        $attachment = $this->get_email_attachment();
        if ($attachment) {
            $message->attachment = $attachment['file'];
            $message->attachname = $attachment['filename'];
        }

        message_send($message);

        // Send CC/BCC copies via email.
        $this->send_cc_bcc_copies($subject, $messagetext, $messagehtml, $user, $course, $placeholders);
    }

    /**
     * Apply company branding to email HTML.
     *
     * @param string $content Email content
     * @param stdClass $course Course object
     * @return string Branded HTML
     */
    protected function apply_email_branding($content, $course) {
        global $CFG, $SITE, $OUTPUT;

        // Get theme primary color (default to professional blue).
        $primarycolor = '#0066cc';

        // Try to get the logo URL.
        $logourl = '';
        $logo = get_config('core_admin', 'logo');
        if (!empty($logo)) {
            $logourl = moodle_url::make_pluginfile_url(
                context_system::instance()->id,
                'core_admin',
                'logo',
                null,
                '/',
                $logo
            )->out(false);
        }

        // Build branded HTML template.
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f4;
    font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f4f4f4; padding: 20px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0"
                    style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header with logo -->
                    <tr>
                        <td style="padding: 30px 40px; text-align: center; border-bottom: 3px solid ' . $primarycolor . ';">';

        if (!empty($logourl)) {
            $html .= '<img src="' . $logourl . '" alt="' . s($SITE->fullname) . '"'
                . ' style="max-width: 200px; max-height: 80px; height: auto;">';
        } else {
            $html .= '<h1 style="margin: 0; color: ' . $primarycolor . '; font-size: 24px;">' . s($SITE->fullname) . '</h1>';
        }

        $html .= '</td>
                    </tr>
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px;">
                            <div style="color: #333333; font-size: 16px; line-height: 1.6;">
                                ' . $content . '
                            </div>
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="padding: 20px 40px; background-color: #f8f9fa; border-radius: 0 0 8px 8px; text-align: center;">
                            <p style="margin: 0; color: #666666; font-size: 12px;">
                                This email was sent by ' . s($SITE->fullname) . '<br>
                                <a href="' . $CFG->wwwroot . '" style="color: ' . $primarycolor . ';">' . $CFG->wwwroot . '</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';

        return $html;
    }

    /**
     * Get email attachment if configured.
     *
     * @return array|null Attachment info or null
     */
    protected function get_email_attachment() {
        $fs = get_file_storage();
        $files = $fs->get_area_files(
            context_system::instance()->id,
            'enrol_prerequisite',
            'emailattachment',
            0,
            'itemid, filepath, filename',
            false
        );

        foreach ($files as $file) {
            if ($file->get_filename() !== '.') {
                return [
                    'file' => $file,
                    'filename' => $file->get_filename(),
                ];
            }
        }

        return null;
    }

    /**
     * Send CC and BCC copies of the email.
     *
     * @param string $subject Email subject
     * @param string $messagetext Plain text message
     * @param string $messagehtml HTML message
     * @param stdClass $user Original recipient
     * @param stdClass $course Course object
     * @param array $placeholders Placeholder values
     */
    protected function send_cc_bcc_copies($subject, $messagetext, $messagehtml, $user, $course, $placeholders) {
        $ccrecipients = $this->get_config('emailcc', '');
        $bccrecipients = $this->get_config('emailbcc', '');

        // Replace placeholders in CC/BCC fields.
        $ccrecipients = str_replace(array_keys($placeholders), array_values($placeholders), $ccrecipients);
        $bccrecipients = str_replace(array_keys($placeholders), array_values($placeholders), $bccrecipients);

        // Parse email addresses.
        $ccemails = $this->parse_email_list($ccrecipients);
        $bcchemails = $this->parse_email_list($bccrecipients);

        // Send CC copies.
        foreach ($ccemails as $email) {
            $this->send_email_copy($email, $subject, $messagetext, $messagehtml, $user, false);
        }

        // Send BCC copies.
        foreach ($bcchemails as $email) {
            $this->send_email_copy($email, $subject, $messagetext, $messagehtml, $user, true);
        }
    }

    /**
     * Parse comma-separated email list.
     *
     * @param string $emaillist Comma-separated emails
     * @return array Valid email addresses
     */
    protected function parse_email_list($emaillist) {
        if (empty($emaillist)) {
            return [];
        }

        $emails = [];
        $parts = explode(',', $emaillist);
        foreach ($parts as $email) {
            $email = trim($email);
            if (validate_email($email)) {
                $emails[] = $email;
            }
        }

        return $emails;
    }

    /**
     * Send a copy of the email to CC/BCC recipient.
     *
     * @param string $email Recipient email
     * @param string $subject Email subject
     * @param string $messagetext Plain text message
     * @param string $messagehtml HTML message
     * @param stdClass $originaluser Original student
     * @param bool $isbcc Whether this is a BCC copy
     */
    protected function send_email_copy($email, $subject, $messagetext, $messagehtml, $originaluser, $isbcc) {
        global $DB;

        // Try to find user by email, otherwise create dummy user object.
        $recipient = $DB->get_record('user', ['email' => $email, 'deleted' => 0]);
        if (!$recipient) {
            $recipient = new stdClass();
            $recipient->id = -1;
            $recipient->email = $email;
            $recipient->firstname = '';
            $recipient->lastname = '';
            $recipient->mailformat = 1;
            $recipient->auth = 'manual';
            $recipient->deleted = 0;
            $recipient->suspended = 0;
        }

        // Modify subject to indicate it's a copy.
        $copysubject = $isbcc ? $subject : "[Copy] " . $subject;

        // Add note about original recipient.
        $copynote = "\n\n---\nThis is a copy of an email sent to: " . fullname($originaluser) . " (" . $originaluser->email . ")";
        $copymessagetext = $messagetext . $copynote;
        $copymessagehtml = $messagehtml . '<hr><p style="font-size: 12px; color: #666;">This is a copy of an email sent to: '
            . s(fullname($originaluser)) . ' (' . s($originaluser->email) . ')</p>';

        // Use Moodle's email function directly for external recipients.
        email_to_user(
            $recipient,
            \core_user::get_noreply_user(),
            $copysubject,
            $copymessagetext,
            $copymessagehtml
        );
    }

    /**
     * Returns enrolment instance manage link.
     *
     * @param navigation_node $instancesnode Navigation node
     * @param stdClass $instance Enrol instance
     * @return null|moodle_url
     */
    public function add_course_navigation($instancesnode, stdClass $instance) {
        if ($instance->enrol !== 'prerequisite') {
            throw new coding_exception('Invalid enrol instance type!');
        }

        $context = context_course::instance($instance->courseid);
        if (has_capability('enrol/prerequisite:config', $context)) {
            $managelink = new moodle_url('/enrol/prerequisite/manage.php', ['enrolid' => $instance->id]);
            $instancesnode->add($this->get_instance_name($instance), $managelink, navigation_node::TYPE_SETTING);
        }
    }

    /**
     * Gets an array of the user enrolment actions.
     *
     * @param course_enrolment_manager $manager Enrolment manager
     * @param stdClass $ue User enrolment
     * @return array An array of user_enrolment_action objects
     */
    public function get_user_enrolment_actions(course_enrolment_manager $manager, $ue) {
        $actions = [];
        $context = $manager->get_context();
        $instance = $ue->enrolmentinstance;
        $params = $manager->get_moodlepage()->url->params();
        $params['ue'] = $ue->id;

        if ($this->allow_unenrol_user($instance, $ue) && has_capability('enrol/prerequisite:unenrol', $context)) {
            $url = new moodle_url('/enrol/unenroluser.php', $params);
            $actions[] = new user_enrolment_action(
                new pix_icon('t/delete', ''),
                get_string('unenrol', 'enrol'),
                $url,
                ['class' => 'unenrollink', 'rel' => $ue->id]
            );
        }

        if ($this->allow_manage($instance) && has_capability('enrol/prerequisite:manage', $context)) {
            $url = new moodle_url('/enrol/editenrolment.php', $params);
            $actions[] = new user_enrolment_action(
                new pix_icon('t/edit', ''),
                get_string('edit'),
                $url,
                ['class' => 'editenrollink', 'rel' => $ue->id]
            );
        }

        return $actions;
    }

    /**
     * Return an array of valid options for the status.
     *
     * @return array
     */
    protected function get_status_options() {
        return [
            ENROL_INSTANCE_ENABLED => get_string('yes'),
            ENROL_INSTANCE_DISABLED => get_string('no'),
        ];
    }

    /**
     * Return an array of valid options for roles.
     *
     * @param stdClass $instance Enrol instance
     * @param context $context Context
     * @return array
     */
    protected function get_role_options($instance, $context) {
        $roles = get_assignable_roles($context, ROLENAME_BOTH);
        return $roles;
    }

    /**
     * Add elements to the edit instance form.
     *
     * @param stdClass $instance Enrol instance (or null for adding new)
     * @param MoodleQuickForm $mform The form
     * @param context $context The context
     * @return void
     */
    public function edit_instance_form($instance, MoodleQuickForm $mform, $context) {
        global $DB;

        // Handle null instance for new instances (Moodle 4.4+ compatibility).
        if (!$instance) {
            $instance = new stdClass();
        }

        // Get the current course ID.
        $currentcourseid = !empty($instance->courseid) ? $instance->courseid : $context->instanceid;

        // Instance name.
        $mform->addElement('text', 'name', get_string('custominstancename', 'enrol'));
        $mform->setType('name', PARAM_TEXT);

        // Prerequisite course selector.
        $coursedata = $this->get_available_prerequisite_courses($currentcourseid);
        $courses = $coursedata['options'];
        $hascoursesnocompletion = $coursedata['has_courses_no_completion'];

        $mform->addElement('select', 'customint1', get_string('prerequisitecourse', 'enrol_prerequisite'), $courses);
        $mform->addHelpButton('customint1', 'prerequisitecourse', 'enrol_prerequisite');
        $mform->addRule('customint1', get_string('required'), 'required', null, 'client');

        // Show warning if some courses don't have completion enabled.
        if ($hascoursesnocompletion) {
            $mform->addElement(
                'static',
                'completionwarning',
                '',
                '<div class="alert alert-warning">' . get_string('completionwarning', 'enrol_prerequisite') . '</div>'
            );
        }

        // Set the current value if editing.
        if ($instance && !empty($instance->customint1)) {
            $mform->setDefault('customint1', $instance->customint1);
        }

        // Status (enabled/disabled).
        $options = $this->get_status_options();
        $mform->addElement('select', 'status', get_string('status'), $options);
        $mform->addHelpButton('status', 'status', 'enrol_prerequisite');
        if ($instance) {
            $mform->setDefault('status', $instance->status);
        } else {
            $mform->setDefault('status', ENROL_INSTANCE_ENABLED);
        }

        // Role assignment.
        $roles = $this->get_role_options($instance, $context);
        $mform->addElement('select', 'roleid', get_string('assignrole', 'enrol_prerequisite'), $roles);
        if ($instance) {
            $mform->setDefault('roleid', $instance->roleid);
        } else {
            $mform->setDefault('roleid', $this->get_config('roleid', 0));
        }

        // Enrolment duration.
        $mform->addElement('duration', 'enrolperiod', get_string('enrolperiod', 'enrol_prerequisite'), ['optional' => true]);
        $mform->addHelpButton('enrolperiod', 'enrolperiod', 'enrol_prerequisite');
        if ($instance) {
            $mform->setDefault('enrolperiod', $instance->enrolperiod);
        } else {
            $mform->setDefault('enrolperiod', $this->get_config('enrolperiod', 0));
        }

        // Start date.
        $mform->addElement(
            'date_time_selector',
            'enrolstartdate',
            get_string('enrolstartdate', 'enrol_prerequisite'),
            ['optional' => true]
        );
        $mform->addHelpButton('enrolstartdate', 'enrolstartdate', 'enrol_prerequisite');
        if ($instance) {
            $mform->setDefault('enrolstartdate', $instance->enrolstartdate);
        }

        // End date.
        $mform->addElement(
            'date_time_selector',
            'enrolenddate',
            get_string('enrolenddate', 'enrol_prerequisite'),
            ['optional' => true]
        );
        $mform->addHelpButton('enrolenddate', 'enrolenddate', 'enrol_prerequisite');
        if ($instance) {
            $mform->setDefault('enrolenddate', $instance->enrolenddate);
        }
    }

    /**
     * Validate edit instance form data.
     *
     * @param array $data Form data
     * @param array $files Files
     * @param stdClass $instance Enrol instance
     * @param context $context Context
     * @return array Errors
     */
    public function edit_instance_validation($data, $files, $instance, $context) {
        $errors = [];

        // Check that a prerequisite course is selected.
        if (empty($data['customint1'])) {
            $errors['customint1'] = get_string('required');
        }

        // Get the course ID - from instance if editing, from context if adding new.
        $courseid = $instance ? $instance->courseid : $context->instanceid;

        // Check that the prerequisite is not the same course.
        if (!empty($data['customint1']) && $data['customint1'] == $courseid) {
            $errors['customint1'] = get_string('samecourse', 'enrol_prerequisite');
        }

        // Validate dates.
        if (!empty($data['enrolstartdate']) && !empty($data['enrolenddate'])) {
            if ($data['enrolenddate'] < $data['enrolstartdate']) {
                $errors['enrolenddate'] = get_string('enrolenddaterror', 'enrol');
            }
        }

        return $errors;
    }

    /**
     * Get available courses that can be prerequisites.
     *
     * @param int $currentcourseid The current course ID (to exclude)
     * @return array Contains 'options' (course list) and 'has_courses_no_completion' flag
     */
    protected function get_available_prerequisite_courses($currentcourseid = 0) {
        global $DB;

        $courses = ['' => get_string('selectcourse', 'enrol_prerequisite')];
        $hascoursesnocompletion = false;

        // Get all visible courses (both with and without completion).
        $sql = "SELECT c.id, c.fullname, c.shortname, c.enablecompletion, cat.name as categoryname
                  FROM {course} c
                  JOIN {course_categories} cat ON cat.id = c.category
                 WHERE c.id != :currentcourse
                   AND c.id != :siteid
                   AND c.visible = 1
              ORDER BY cat.sortorder, c.sortorder";

        $params = [
            'currentcourse' => $currentcourseid,
            'siteid' => SITEID,
        ];

        $records = $DB->get_records_sql($sql, $params);

        foreach ($records as $course) {
            $label = format_string($course->categoryname) . ' / ' . format_string($course->fullname);

            // Mark courses without completion enabled.
            if (!$course->enablecompletion) {
                $label .= ' ' . get_string('nocompletion', 'enrol_prerequisite');
                $hascoursesnocompletion = true;
            }

            $courses[$course->id] = $label;
        }

        if (count($courses) <= 1) {
            $courses = ['' => get_string('nocourses', 'enrol_prerequisite')];
        }

        return [
            'options' => $courses,
            'has_courses_no_completion' => $hascoursesnocompletion,
        ];
    }

    /**
     * Check if the user has completed the prerequisite course.
     *
     * @param stdClass $instance Enrol instance
     * @param int $userid User ID
     * @return bool True if prerequisite is completed
     */
    public function is_prerequisite_completed($instance, $userid) {
        global $DB;

        if (empty($instance->customint1)) {
            return true; // No prerequisite configured.
        }

        $completion = $DB->get_record('course_completions', [
            'userid' => $userid,
            'course' => $instance->customint1,
        ]);

        return $completion && !empty($completion->timecompleted);
    }

    /**
     * Get the prerequisite course name.
     *
     * @param stdClass $instance Enrol instance
     * @return string|null Course name or null
     */
    public function get_prerequisite_course_name($instance) {
        global $DB;

        if (empty($instance->customint1)) {
            return null;
        }

        $course = $DB->get_record('course', ['id' => $instance->customint1], 'id, fullname');
        if ($course) {
            return format_string($course->fullname);
        }

        return null;
    }

    /**
     * Restore instance and map settings to new course.
     *
     * @param restore_enrolments_structure_step $step Restore step
     * @param stdClass $data Restore data
     * @param stdClass $course Course
     * @param int $oldid Old instance ID
     */
    public function restore_instance(restore_enrolments_structure_step $step, stdClass $data, $course, $oldid) {
        global $DB;

        // Try to map the old prerequisite course to a new one if it was restored.
        if (!empty($data->customint1)) {
            $data->customint1 = $step->get_mappingid('course', $data->customint1);
        }

        if ($data->status == ENROL_INSTANCE_DISABLED) {
            $data->status = ENROL_INSTANCE_ENABLED;
        }

        $existing = ['roleid' => $data->roleid, 'courseid' => $course->id, 'enrol' => $this->get_name()];
        if ($instance = $DB->get_record('enrol', $existing)) {
            $instanceid = $instance->id;
        } else {
            $instanceid = $this->add_instance($course, (array)$data);
        }

        $step->set_mapping('enrol', $oldid, $instanceid);
    }

    /**
     * Restore user enrolment.
     *
     * @param restore_enrolments_structure_step $step Restore step
     * @param stdClass $data Data
     * @param stdClass $instance Instance
     * @param int $userid User ID
     * @param int $oldinstancestatus Old status
     */
    public function restore_user_enrolment(restore_enrolments_structure_step $step, $data, $instance, $userid, $oldinstancestatus) {
        $this->enrol_user($instance, $userid, null, $data->timestart, $data->timeend, $data->status);
    }
}

/**
 * Check if a user meets ALL prerequisites for a course.
 *
 * This is the enforcement function called by the My Courses filter hook.
 * It checks all prerequisite gates for a target course.
 *
 * @param int $courseid The target course ID
 * @param int $userid The user ID to check
 * @return bool True if user meets all prerequisites (or no prerequisites exist)
 */
function enrol_prerequisite_user_meets_prereqs(int $courseid, int $userid): bool {
    global $DB;

    $gates = $DB->get_records('enrol_prerequisite_gates', ['targetcourseid' => $courseid]);

    if (empty($gates)) {
        return true;
    }

    $unlockmode = \enrol_prerequisite\observer::get_unlock_mode($courseid);

    if ($unlockmode === 'any') {
        foreach ($gates as $gate) {
            $completion = $DB->get_record('course_completions', [
                'userid' => $userid,
                'course' => $gate->prerequisiteid,
            ]);
            if ($completion && !empty($completion->timecompleted)) {
                return true;
            }
        }
        return false;
    }

    foreach ($gates as $gate) {
        $completion = $DB->get_record('course_completions', [
            'userid' => $userid,
            'course' => $gate->prerequisiteid,
        ]);
        if (!$completion || empty($completion->timecompleted)) {
            return false;
        }
    }

    return true;
}

/**
 * Moodle 4.1 to 4.3: tell a learner held back by a gate which course to finish first.
 * Moodle 4.4 and later use the hook in db/hooks.php instead.
 *
 * @return void
 */
function enrol_prerequisite_before_http_headers(): void {
    \enrol_prerequisite\hook_callbacks::add_pending_notice();
}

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
 * Event observer for enrol_prerequisite - Gatekeeper architecture.
 *
 * Handles:
 * 1. user_enrolment_created - Suspend if prerequisite not completed
 * 2. course_completed - Activate all gated enrolments for completed prerequisite
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_prerequisite;

/**
 * Event observer class.
 */
class observer {
    /** @var array Per-request cache of exempt user IDs, keyed by course ID. */
    protected static $exemptcache = [];

    /** @var array<int, int> User enrolment id => course id, for enrolments suspended in this request. */
    protected static $suspendedthisrequest = [];

    /**
     * Handle user enrolment created event.
     *
     * When a user is enrolled (via cohort sync, manual, self, etc.),
     * check if the course has a prerequisite gate. If so, and the user
     * hasn't completed the prerequisite, suspend their enrolment.
     *
     * @param \core\event\user_enrolment_created $event
     */
    public static function user_enrolment_created(\core\event\user_enrolment_created $event) {
        global $DB;

        $userid = $event->relateduserid;
        $courseid = $event->courseid;
        $enrolid = $event->objectid;

        // Get the user enrolment record.
        $ue = $DB->get_record('user_enrolments', ['id' => $enrolid]);
        if (!$ue) {
            return;
        }

        // Get the enrol instance to check the method type.
        $enrolinstance = $DB->get_record('enrol', ['id' => $ue->enrolid]);
        if (!$enrolinstance) {
            return;
        }

        // Don't gate the prerequisite enrol method itself (if used for manual fallback).
        if ($enrolinstance->enrol === 'prerequisite') {
            return;
        }

        // Check if this course has any prerequisite gates.
        $gates = $DB->get_records('enrol_prerequisite_gates', ['targetcourseid' => $courseid]);
        if (empty($gates)) {
            return; // No gates for this course.
        }

        // Check if any gate applies to this enrolment method.
        $isgated = false;
        foreach ($gates as $gate) {
            if (self::is_method_gated($enrolinstance->enrol, $gate->gatedmethods)) {
                $isgated = true;
                break;
            }
        }

        if (!$isgated) {
            return;
        }

        // Staff are never gated.
        // They are permanently enrolled in courses they will never complete.
        if (self::is_exempt($userid, $courseid)) {
            return;
        }

        // Use the unified prerequisite check which respects unlock mode.
        if (!self::all_prerequisites_met($userid, $courseid)) {
            self::suspend_enrolment($ue);
            // Moodle assigns the role after this event, so a teacher looks like a learner here.
            // Remember the suspension so role_assigned() can undo it once the role arrives.
            self::$suspendedthisrequest[(int)$ue->id] = (int)$courseid;
        }
    }

    /**
     * Handle role assigned event.
     *
     * Moodle fires user_enrolment_created before it assigns the enrolment's role, so a
     * teacher enrolled into a gated course is suspended as if they were a learner. When
     * the role arrives and makes them exempt, reactivate the enrolments suspended in this
     * request.
     *
     * @param \core\event\role_assigned $event
     */
    public static function role_assigned(\core\event\role_assigned $event) {
        global $DB;

        if (empty(self::$suspendedthisrequest) || $event->contextlevel != CONTEXT_COURSE) {
            return;
        }
        $courseid = (int)$event->courseid;
        $userid = (int)$event->relateduserid;
        self::reset_exempt_cache($courseid);
        if (!self::is_exempt($userid, $courseid)) {
            return;
        }
        foreach (self::$suspendedthisrequest as $ueid => $uecourseid) {
            if ($uecourseid !== $courseid) {
                continue;
            }
            $ue = $DB->get_record('user_enrolments', ['id' => $ueid, 'userid' => $userid]);
            if ($ue && $ue->status == ENROL_USER_SUSPENDED) {
                self::activate_enrolment($ue);
            }
            unset(self::$suspendedthisrequest[$ueid]);
        }
    }

    /**
     * Handle course completed event.
     *
     * When a user completes a course that is a prerequisite for other courses,
     * activate all their suspended enrolments in those target courses.
     *
     * @param \core\event\course_completed $event
     */
    public static function course_completed(\core\event\course_completed $event) {
        global $DB;

        $userid = $event->relateduserid;
        $completedcourseid = $event->courseid;

        // Find all courses that have this course as a prerequisite.
        $gates = $DB->get_records('enrol_prerequisite_gates', ['prerequisiteid' => $completedcourseid]);
        if (empty($gates)) {
            return; // This course isn't a prerequisite for anything.
        }

        foreach ($gates as $gate) {
            $targetcourseid = $gate->targetcourseid;

            // Find all suspended enrolments for this user in the target course.
            $sql = "SELECT ue.*
                      FROM {user_enrolments} ue
                      JOIN {enrol} e ON e.id = ue.enrolid
                     WHERE ue.userid = :userid
                       AND e.courseid = :courseid
                       AND ue.status = :suspended";

            $params = [
                'userid' => $userid,
                'courseid' => $targetcourseid,
                'suspended' => ENROL_USER_SUSPENDED,
            ];

            $enrolments = $DB->get_records_sql($sql, $params);

            foreach ($enrolments as $ue) {
                // Get the enrol instance.
                $enrolinstance = $DB->get_record('enrol', ['id' => $ue->enrolid]);
                if (!$enrolinstance) {
                    continue;
                }

                // Check if this method is gated.
                if (!self::is_method_gated($enrolinstance->enrol, $gate->gatedmethods)) {
                    continue;
                }

                // Check if ALL prerequisites for this course are now met.
                if (self::all_prerequisites_met($userid, $targetcourseid)) {
                    // Activate the enrolment.
                    self::activate_enrolment($ue);
                }
            }
        }

        // Invalidate caches for the user.
        \cache_helper::purge_by_event('changesincourse');
    }

    /**
     * Check if an enrolment method should be gated.
     *
     * @param string $method The enrolment method name (cohort, manual, self, etc.)
     * @param string|null $gatedmethods JSON array of gated methods, or null for all.
     * @return bool
     */
    protected static function is_method_gated($method, $gatedmethods) {
        // If no methods specified, gate all methods.
        if (empty($gatedmethods)) {
            return true;
        }

        $methods = json_decode($gatedmethods, true);
        if (!is_array($methods)) {
            return true; // Invalid JSON, assume all gated.
        }

        return in_array($method, $methods);
    }

    /**
     * Check if a user has completed a course.
     *
     * @param int $userid User ID
     * @param int $courseid Course ID
     * @return bool
     */
    protected static function has_completed_course($userid, $courseid) {
        global $DB;

        $completion = $DB->get_record('course_completions', [
            'userid' => $userid,
            'course' => $courseid,
        ]);

        return $completion && !empty($completion->timecompleted);
    }

    /**
     * Get the unlock mode for a target course ('all' or 'any').
     *
     * @param int $targetcourseid Target course ID
     * @return string 'all' or 'any'
     */
    public static function get_unlock_mode($targetcourseid) {
        global $DB;

        $config = $DB->get_record('enrol_prerequisite_config', ['targetcourseid' => $targetcourseid]);
        if ($config && !empty($config->unlockmode)) {
            return $config->unlockmode;
        }
        return 'all';
    }

    /**
     * Check if prerequisites for a target course are met.
     *
     * Respects the unlock mode setting:
     * - 'all' (default): Every prerequisite must be completed.
     * - 'any': At least one prerequisite must be completed.
     *
     * @param int $userid User ID
     * @param int $targetcourseid Target course ID
     * @return bool
     */
    protected static function all_prerequisites_met($userid, $targetcourseid) {
        global $DB;

        $gates = $DB->get_records('enrol_prerequisite_gates', ['targetcourseid' => $targetcourseid]);
        if (empty($gates)) {
            return true;
        }

        $unlockmode = self::get_unlock_mode($targetcourseid);

        if ($unlockmode === 'any') {
            foreach ($gates as $gate) {
                if (self::has_completed_course($userid, $gate->prerequisiteid)) {
                    return true;
                }
            }
            return false;
        }

        foreach ($gates as $gate) {
            if (!self::has_completed_course($userid, $gate->prerequisiteid)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Read a bypass setting, falling back to its default when the plugin's
     * settings page has never been saved.
     *
     * @param string $name Setting name
     * @param mixed $default Value to use when unconfigured
     * @return mixed
     */
    protected static function bypass_setting($name, $default) {
        $value = get_config('enrol_prerequisite', $name);
        return ($value === false || $value === null) ? $default : $value;
    }

    /**
     * Get the IDs of every user who must never be gated in a course.
     *
     * Three independent sources, so this works on any site without
     * configuration and can still be tuned when a site needs it:
     *
     * 1. Holders of enrol/prerequisite:bypassgate. Granted by archetype to
     *    manager, coursecreator, editingteacher and teacher, so custom roles
     *    built on those archetypes inherit it automatically on upgrade.
     * 2. Holders of moodle/course:update - anyone who can edit the course is
     *    staff by definition.
     * 3. Roles ticked in the plugin settings. Needed for custom roles created
     *    with no archetype, which inherit nothing.
     *
     * Results are cached per request and keyed by course.
     *
     * @param int $courseid Course ID
     * @return int[] Exempt user IDs
     */
    public static function get_exempt_userids($courseid) {
        $courseid = (int)$courseid;

        if (array_key_exists($courseid, self::$exemptcache)) {
            return self::$exemptcache[$courseid];
        }

        self::$exemptcache[$courseid] = [];

        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$context) {
            return self::$exemptcache[$courseid];
        }

        $exempt = [];

        // Capability holders.
        foreach (['enrol/prerequisite:bypassgate', 'moodle/course:update'] as $capability) {
            foreach (get_users_by_capability($context, $capability, 'u.id') as $user) {
                $exempt[(int)$user->id] = true;
            }
        }

        // Explicitly ticked roles, read straight from role assignments.
        // Enrolment-aware lookups are avoided here on purpose.
        // A user who is already suspended must still be recognised as staff.
        // Otherwise one wrong suspension would lock them out permanently.
        $configured = (string)self::bypass_setting('bypassroles', '');
        $roleids = array_filter(array_map('intval', explode(',', $configured)));
        if ($roleids) {
            foreach (get_role_users($roleids, $context, true, 'ra.id AS raid, u.id', 'u.id') as $user) {
                $exempt[(int)$user->id] = true;
            }
        }

        self::$exemptcache[$courseid] = array_keys($exempt);

        return self::$exemptcache[$courseid];
    }

    /**
     * Should this user be exempt from prerequisite gating in this course?
     *
     * @param int $userid User ID
     * @param int $courseid Course ID
     * @return bool True if the user must never be gated
     */
    public static function is_exempt($userid, $courseid) {
        $userid = (int)$userid;

        if (empty($userid) || isguestuser($userid)) {
            return false;
        }

        if (!self::bypass_setting('bypassenabled', 1)) {
            return false;
        }

        // Site administrators are never gated.
        if (is_siteadmin($userid)) {
            return true;
        }

        return in_array($userid, self::get_exempt_userids($courseid), true);
    }

    /**
     * Reset the per-request exemption cache.
     *
     * Call after changing role assignments or bypass settings within the same
     * request. Mainly used by unit tests.
     *
     * @param int|null $courseid Course to reset, or null for all courses
     */
    public static function reset_exempt_cache($courseid = null) {
        if ($courseid === null) {
            self::$exemptcache = [];
        } else {
            unset(self::$exemptcache[(int)$courseid]);
        }
    }

    /**
     * Suspend a user enrolment using proper Moodle API.
     *
     * @param object $ue User enrolment record
     */
    protected static function suspend_enrolment($ue) {
        global $DB;

        // Already suspended - nothing to do.
        if ($ue->status == ENROL_USER_SUSPENDED) {
            return;
        }

        // Get the enrol instance.
        $instance = $DB->get_record('enrol', ['id' => $ue->enrolid], '*', MUST_EXIST);

        // Get the enrol plugin for this method.
        $plugin = enrol_get_plugin($instance->enrol);
        if (!$plugin) {
            return;
        }

        // Use the plugin's update_user_enrol method which handles caches and events.
        $plugin->update_user_enrol($instance, $ue->userid, ENROL_USER_SUSPENDED);

        // Mark user dirty to ensure accesslib cache is rebuilt.
        mark_user_dirty($ue->userid);
    }

    /**
     * Activate a suspended user enrolment using proper Moodle API.
     *
     * @param object $ue User enrolment record
     */
    protected static function activate_enrolment($ue) {
        global $DB;

        // Already active - nothing to do.
        if ($ue->status == ENROL_USER_ACTIVE) {
            return;
        }

        // Get the enrol instance.
        $instance = $DB->get_record('enrol', ['id' => $ue->enrolid], '*', MUST_EXIST);

        // Get the enrol plugin for this method.
        $plugin = enrol_get_plugin($instance->enrol);
        if (!$plugin) {
            return;
        }

        // Use the plugin's update_user_enrol method which handles caches and events.
        $plugin->update_user_enrol($instance, $ue->userid, ENROL_USER_ACTIVE);

        // Mark user dirty to ensure accesslib cache is rebuilt.
        mark_user_dirty($ue->userid);
    }

    /**
     * Sync all enrolments for a specific user and target course.
     * Called by scheduled task or admin action.
     *
     * @param int $userid User ID
     * @param int $targetcourseid Target course ID
     */
    public static function sync_user_enrolments($userid, $targetcourseid) {
        global $DB;

        // Get all gates for this target course.
        $gates = $DB->get_records('enrol_prerequisite_gates', ['targetcourseid' => $targetcourseid]);
        if (empty($gates)) {
            return;
        }

        // Get all user enrolments in this course.
        $sql = "SELECT ue.*, e.enrol as enrolmethod
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.userid = :userid
                   AND e.courseid = :courseid";

        $enrolments = $DB->get_records_sql($sql, [
            'userid' => $userid,
            'courseid' => $targetcourseid,
        ]);

        // Staff are never gated.
        // Resolved once per user, before any status change is considered.
        $isexempt = self::is_exempt($userid, $targetcourseid);
        $reactivate = (bool)get_config('enrol_prerequisite', 'bypassreactivate');

        foreach ($enrolments as $ue) {
            // Never gate the plugin's own enrolment method.
            // This mirrors user_enrolment_created(), which has always skipped it.
            // Without it the task could suspend enrolments the gate itself created.
            if ($ue->enrolmethod === 'prerequisite') {
                continue;
            }

            // Check if this method is gated by any of the gates.
            $isgated = false;
            foreach ($gates as $gate) {
                if (self::is_method_gated($ue->enrolmethod, $gate->gatedmethods)) {
                    $isgated = true;
                    break;
                }
            }

            if (!$isgated) {
                continue;
            }

            if ($isexempt) {
                // Repair staff suspended by a gate before the bypass existed.
                // Also covers roles that were added to the bypass list later.
                if ($reactivate && $ue->status == ENROL_USER_SUSPENDED) {
                    self::activate_enrolment($ue);
                }
                continue;
            }

            // Check if all prerequisites are met.
            $allmet = self::all_prerequisites_met($userid, $targetcourseid);

            if ($allmet && $ue->status == ENROL_USER_SUSPENDED) {
                // Should be active.
                self::activate_enrolment($ue);
            } else if (!$allmet && $ue->status == ENROL_USER_ACTIVE) {
                // Should be suspended.
                self::suspend_enrolment($ue);
            }
        }
    }

    /**
     * Sync all enrolments for a specific target course.
     * Called by scheduled task.
     *
     * @param int $targetcourseid Target course ID
     */
    public static function sync_course_enrolments($targetcourseid) {
        global $DB;

        // Get all gates for this target course.
        $gates = $DB->get_records('enrol_prerequisite_gates', ['targetcourseid' => $targetcourseid]);
        if (empty($gates)) {
            return;
        }

        // Get all unique users enrolled in this course via gated methods.
        $gatedmethods = [];
        foreach ($gates as $gate) {
            if (empty($gate->gatedmethods)) {
                // All methods are gated.
                $gatedmethods = null;
                break;
            }
            $methods = json_decode($gate->gatedmethods, true);
            if (is_array($methods)) {
                $gatedmethods = array_merge($gatedmethods, $methods);
            }
        }

        // Build SQL to get enrolled users.
        if ($gatedmethods === null) {
            // All methods gated.
            $sql = "SELECT DISTINCT ue.userid
                      FROM {user_enrolments} ue
                      JOIN {enrol} e ON e.id = ue.enrolid
                     WHERE e.courseid = :courseid";
            $params = ['courseid' => $targetcourseid];
        } else {
            $gatedmethods = array_unique($gatedmethods);
            [$insql, $inparams] = $DB->get_in_or_equal($gatedmethods, SQL_PARAMS_NAMED);
            $sql = "SELECT DISTINCT ue.userid
                      FROM {user_enrolments} ue
                      JOIN {enrol} e ON e.id = ue.enrolid
                     WHERE e.courseid = :courseid
                       AND e.enrol $insql";
            $params = array_merge(['courseid' => $targetcourseid], $inparams);
        }

        $users = $DB->get_records_sql($sql, $params);

        foreach ($users as $user) {
            self::sync_user_enrolments($user->userid, $targetcourseid);
        }
    }
}

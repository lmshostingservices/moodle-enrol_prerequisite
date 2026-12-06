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
 * Event observers for the Course Prerequisite enrolment plugin.
 *
 * Gatekeeper architecture - intercepts enrolments from other methods
 * and suspends them until prerequisite courses are completed.
 *
 * @package    enrol_prerequisite
 * @copyright  2025 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    // Listen for new enrolments from ANY method (cohort, manual, self, etc.)
    // and suspend them if the course has a prerequisite gate.
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback' => '\enrol_prerequisite\observer::user_enrolment_created',
        'priority' => 100, // High priority - run before other observers.
    ],
    // Moodle assigns the enrolment's role after user_enrolment_created.
    // Undo a suspension made moments earlier when the role makes the user staff.
    [
        'eventname' => '\core\event\role_assigned',
        'callback' => '\enrol_prerequisite\observer::role_assigned',
    ],
    // Listen for course completion events to activate gated enrolments.
    [
        'eventname' => '\core\event\course_completed',
        'callback' => '\enrol_prerequisite\observer::course_completed',
        'priority' => 0,
    ],
];

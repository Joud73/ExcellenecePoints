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
 * Admin settings for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    global $DB;

    // Assignment submissions.
    $settings->add(new admin_setting_heading(
        'block_excellencepoints/assignmentheading',
        get_string('assignmentheading', 'block_excellencepoints'),
        get_string('assignmentheading_desc', 'block_excellencepoints')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'block_excellencepoints/enable_assignment',
        get_string('enable_assignment', 'block_excellencepoints'),
        get_string('enable_assignment_desc', 'block_excellencepoints'),
        1
    ));
    $settings->add(new admin_setting_configtext(
        'block_excellencepoints/assignmentpoints',
        get_string('assignmentpoints', 'block_excellencepoints'),
        get_string('assignmentpoints_desc', 'block_excellencepoints'),
        10,
        PARAM_INT
    ));

    // Project submissions.
    $settings->add(new admin_setting_heading(
        'block_excellencepoints/projectheading',
        get_string('projectheading', 'block_excellencepoints'),
        get_string('projectheading_desc', 'block_excellencepoints')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'block_excellencepoints/enable_project',
        get_string('enable_project', 'block_excellencepoints'),
        get_string('enable_project_desc', 'block_excellencepoints'),
        1
    ));
    $settings->add(new admin_setting_configtext(
        'block_excellencepoints/projectpoints',
        get_string('projectpoints', 'block_excellencepoints'),
        get_string('projectpoints_desc', 'block_excellencepoints'),
        20,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'block_excellencepoints/projectprefix',
        get_string('projectprefix', 'block_excellencepoints'),
        get_string('projectprefix_desc', 'block_excellencepoints'),
        'PROJECT_',
        PARAM_NOTAGS
    ));

    // Quiz completions.
    $settings->add(new admin_setting_heading(
        'block_excellencepoints/quizheading',
        get_string('quizheading', 'block_excellencepoints'),
        get_string('quizheading_desc', 'block_excellencepoints')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'block_excellencepoints/enable_quiz',
        get_string('enable_quiz', 'block_excellencepoints'),
        get_string('enable_quiz_desc', 'block_excellencepoints'),
        1
    ));
    $settings->add(new admin_setting_configselect(
        'block_excellencepoints/quizcompletionmode',
        get_string('quizcompletionmode', 'block_excellencepoints'),
        get_string('quizcompletionmode_desc', 'block_excellencepoints'),
        \block_excellencepoints\point_calculator::QUIZ_MODE_FIRSTATTEMPT,
        [
            \block_excellencepoints\point_calculator::QUIZ_MODE_FIRSTATTEMPT =>
                get_string('quizmode_firstattempt', 'block_excellencepoints'),
            \block_excellencepoints\point_calculator::QUIZ_MODE_ANYATTEMPT =>
                get_string('quizmode_anyattempt', 'block_excellencepoints'),
        ]
    ));
    $settings->add(new admin_setting_configtext(
        'block_excellencepoints/quizpoints',
        get_string('quizpoints', 'block_excellencepoints'),
        get_string('quizpoints_desc', 'block_excellencepoints'),
        5,
        PARAM_INT
    ));

    // Attendance.
    $settings->add(new admin_setting_heading(
        'block_excellencepoints/attendanceheading',
        get_string('attendanceheading', 'block_excellencepoints'),
        get_string('attendanceheading_desc', 'block_excellencepoints')
    ));

    if (\block_excellencepoints\point_calculator::attendance_installed()) {
        $settings->add(new admin_setting_configcheckbox(
            'block_excellencepoints/enable_attendance',
            get_string('enable_attendance', 'block_excellencepoints'),
            get_string('enable_attendance_desc', 'block_excellencepoints'),
            1
        ));

        // Build the default mapping and the help text from the acronyms that
        // actually exist on this site (course-agnostic, matched by acronym).
        $mappingdefault = "P=2\nL=1\nE=1\nA=0";
        $statusinfo = get_string('nostatusesfound', 'block_excellencepoints');
        try {
            $acronyms = $DB->get_fieldset_sql(
                'SELECT DISTINCT acronym FROM {attendance_statuses} WHERE deleted = 0 ORDER BY acronym'
            );
            if ($acronyms) {
                $mappingdefault = implode("\n", array_map(static function (string $acronym): string {
                    return $acronym . '=0';
                }, $acronyms));
                $statusinfo = s(implode(', ', $acronyms));
            }
        } catch (\dml_exception $e) {
            // Table unavailable mid-upgrade: keep the generic default.
            $acronyms = [];
        }

        $settings->add(new admin_setting_configtextarea(
            'block_excellencepoints/attendancemapping',
            get_string('attendancemapping', 'block_excellencepoints'),
            get_string('attendancemapping_desc', 'block_excellencepoints', $statusinfo),
            $mappingdefault,
            PARAM_RAW
        ));
    } else {
        $settings->add(new admin_setting_heading(
            'block_excellencepoints/attendanceunavailable',
            '',
            get_string('attendancenotinstalled', 'block_excellencepoints')
        ));
    }

    // Reconciliation (informational; schedule managed under Scheduled tasks).
    $settings->add(new admin_setting_heading(
        'block_excellencepoints/reconciliationheading',
        get_string('reconciliationheading', 'block_excellencepoints'),
        get_string('reconciliationheading_desc', 'block_excellencepoints')
    ));
}

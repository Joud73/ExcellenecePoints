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
 * Event observers for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace block_excellencepoints;

/**
 * Awards excellence points in response to activity events.
 *
 * Each handler validates the source row, classifies it against the plugin
 * settings and delegates the idempotent write to point_calculator::award().
 *
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class observer {

    /**
     * A student submitted an assignment.
     *
     * Classified as a project when the course-module ID number starts with
     * the configured project prefix, otherwise as an assignment. One award
     * per user per activity: resubmissions and reopened attempts never earn
     * additional points.
     *
     * @param \mod_assign\event\assessable_submitted $event The event.
     * @return void
     */
    public static function assessable_submitted(\mod_assign\event\assessable_submitted $event): void {
        global $DB;

        $userid = (int) $event->userid;
        if ($userid <= 0) {
            return;
        }
        $cmid = (int) $event->contextinstanceid;
        $courseid = (int) $event->courseid;
        $submissionid = (int) $event->objectid;

        $idnumber = (string) $DB->get_field('course_modules', 'idnumber', ['id' => $cmid]);
        $criterion = point_calculator::is_project_idnumber($idnumber)
            ? point_calculator::CRITERION_PROJECT
            : point_calculator::CRITERION_ASSIGNMENT;

        if (!point_calculator::is_enabled($criterion)) {
            return;
        }
        if (point_calculator::has_award($criterion, $userid, $cmid)) {
            return;
        }

        point_calculator::award($userid, $courseid, $cmid, $criterion,
            point_calculator::get_points($criterion), 'assign_submission', $submissionid);
    }

    /**
     * A student submitted a quiz attempt.
     *
     * In first-attempt mode only the first finished attempt per quiz earns
     * points; in any-attempt mode every finished attempt does. Teacher
     * previews never earn points.
     *
     * @param \mod_quiz\event\attempt_submitted $event The event.
     * @return void
     */
    public static function quiz_attempt_submitted(\mod_quiz\event\attempt_submitted $event): void {
        global $DB;

        if (!point_calculator::is_enabled(point_calculator::CRITERION_QUIZ)) {
            return;
        }

        $attemptid = (int) $event->objectid;
        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid]);
        if (!$attempt || !empty($attempt->preview) || $attempt->state !== 'finished') {
            return;
        }

        $userid = (int) $attempt->userid;
        $cmid = (int) $event->contextinstanceid;
        $courseid = (int) $event->courseid;

        if (point_calculator::get_quiz_completion_mode() === point_calculator::QUIZ_MODE_FIRSTATTEMPT
                && point_calculator::has_award(point_calculator::CRITERION_QUIZ, $userid, $cmid)) {
            return;
        }

        point_calculator::award($userid, $courseid, $cmid, point_calculator::CRITERION_QUIZ,
            point_calculator::get_points(point_calculator::CRITERION_QUIZ), 'quiz_attempts', $attemptid);
    }

    /**
     * Attendance was taken for a session.
     *
     * The event fires once per session for a whole set of students, so the
     * handler iterates the attendance log rows of that session and awards
     * each affected student individually according to the status mapping.
     *
     * Type-hinted against the event base class because mod_attendance is a
     * third-party plugin that may not be installed (in which case this
     * observer simply never runs).
     *
     * @param \core\event\base $event The mod_attendance attendance_taken event.
     * @return void
     */
    public static function attendance_taken(\core\event\base $event): void {
        $other = $event->other;
        $sessionid = (int) ($other['sessionid'] ?? $event->objectid);
        if ($sessionid <= 0) {
            return;
        }
        self::process_attendance_session($sessionid, (int) $event->contextinstanceid, (int) $event->courseid);
    }

    /**
     * Award points for every logged status of one attendance session.
     *
     * Split out from the event handler so it can be exercised directly in
     * unit tests without constructing third-party event objects.
     *
     * @param int $sessionid The attendance session id.
     * @param int $cmid The attendance course module id.
     * @param int $courseid The course id.
     * @return void
     */
    public static function process_attendance_session(int $sessionid, int $cmid, int $courseid): void {
        global $DB;

        if (!point_calculator::is_enabled(point_calculator::CRITERION_ATTENDANCE)) {
            return;
        }
        $map = point_calculator::get_attendance_status_points();
        if (!$map) {
            return;
        }

        $rs = $DB->get_recordset_sql(
            'SELECT al.id, al.studentid, ast.acronym
               FROM {attendance_log} al
               JOIN {attendance_statuses} ast ON ast.id = al.statusid
              WHERE al.sessionid = :sessionid',
            ['sessionid' => $sessionid]
        );
        foreach ($rs as $row) {
            $points = $map[\core_text::strtoupper(trim($row->acronym))] ?? 0;
            if ($points <= 0) {
                continue;
            }
            point_calculator::award((int) $row->studentid, $courseid, $cmid,
                point_calculator::CRITERION_ATTENDANCE, $points, 'attendance_log', (int) $row->id);
        }
        $rs->close();
    }
}

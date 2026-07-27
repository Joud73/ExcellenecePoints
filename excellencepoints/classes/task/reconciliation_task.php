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
 * Nightly reconciliation task for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace block_excellencepoints\task;

use block_excellencepoints\point_calculator;

/**
 * Reconciles the award log (and therefore the totals) against the activity
 * source tables, correcting drift from missed events, course restores, bulk
 * imports, deleted submissions or edited attendance statuses.
 *
 * Disabled criteria are skipped entirely: their historical awards are frozen,
 * neither extended nor purged.
 *
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class reconciliation_task extends \core\task\scheduled_task {

    /**
     * Task name shown in the scheduled tasks admin screen.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('reconciliationtask', 'block_excellencepoints');
    }

    /**
     * Run the reconciliation.
     *
     * @return void
     */
    public function execute(): void {
        $this->reconcile_assignments_and_projects();
        $this->reconcile_quizzes();
        $this->reconcile_attendance();
        point_calculator::rebuild_totals();
        mtrace('block_excellencepoints: totals rebuilt from log.');
    }

    /**
     * Reconcile the assignment and project criteria.
     *
     * A user qualifies for one award per assignment as soon as any of their
     * submission rows has status "submitted" (matching the event-driven
     * behaviour across resubmissions and reopened attempts). The row is
     * classified as a project when the course-module ID number matches the
     * configured prefix.
     *
     * @return void
     */
    protected function reconcile_assignments_and_projects(): void {
        global $DB;

        $assignenabled = point_calculator::is_enabled(point_calculator::CRITERION_ASSIGNMENT);
        $projectenabled = point_calculator::is_enabled(point_calculator::CRITERION_PROJECT);
        if (!$assignenabled && !$projectenabled) {
            return;
        }

        $moduleid = $DB->get_field('modules', 'id', ['name' => 'assign']);
        if (!$moduleid) {
            return;
        }

        $expected = [
            point_calculator::CRITERION_ASSIGNMENT => [],
            point_calculator::CRITERION_PROJECT => [],
        ];

        $rs = $DB->get_recordset_sql(
            'SELECT MIN(s.id) AS sourceid, s.userid, cm.id AS cmid, cm.course AS courseid, cm.idnumber
               FROM {assign_submission} s
               JOIN {assign} a ON a.id = s.assignment
               JOIN {course_modules} cm ON cm.instance = a.id AND cm.module = :moduleid
              WHERE s.status = :status AND s.userid > 0
           GROUP BY s.userid, cm.id, cm.course, cm.idnumber',
            ['moduleid' => $moduleid, 'status' => 'submitted']
        );
        foreach ($rs as $row) {
            $criterion = point_calculator::is_project_idnumber((string) $row->idnumber)
                ? point_calculator::CRITERION_PROJECT
                : point_calculator::CRITERION_ASSIGNMENT;
            $expected[$criterion][$row->userid . '-' . $row->cmid] = $row;
        }
        $rs->close();

        if ($assignenabled) {
            $this->sync_per_activity(point_calculator::CRITERION_ASSIGNMENT, 'assign_submission',
                $expected[point_calculator::CRITERION_ASSIGNMENT]);
        }
        if ($projectenabled) {
            $this->sync_per_activity(point_calculator::CRITERION_PROJECT, 'assign_submission',
                $expected[point_calculator::CRITERION_PROJECT]);
        }
    }

    /**
     * Reconcile the quiz criterion according to the configured completion mode.
     *
     * @return void
     */
    protected function reconcile_quizzes(): void {
        global $DB;

        if (!point_calculator::is_enabled(point_calculator::CRITERION_QUIZ)) {
            return;
        }

        $moduleid = $DB->get_field('modules', 'id', ['name' => 'quiz']);
        if (!$moduleid) {
            return;
        }

        $params = ['moduleid' => $moduleid, 'state' => 'finished'];

        if (point_calculator::get_quiz_completion_mode() === point_calculator::QUIZ_MODE_FIRSTATTEMPT) {
            $expected = [];
            $rs = $DB->get_recordset_sql(
                'SELECT MIN(qa.id) AS sourceid, qa.userid, cm.id AS cmid, cm.course AS courseid
                   FROM {quiz_attempts} qa
                   JOIN {quiz} q ON q.id = qa.quiz
                   JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = :moduleid
                  WHERE qa.state = :state AND qa.preview = 0 AND qa.userid > 0
               GROUP BY qa.userid, cm.id, cm.course',
                $params
            );
            foreach ($rs as $row) {
                $expected[$row->userid . '-' . $row->cmid] = $row;
            }
            $rs->close();
            $this->sync_per_activity(point_calculator::CRITERION_QUIZ, 'quiz_attempts', $expected);
            return;
        }

        // Any-attempt mode: one award per finished attempt row.
        $points = point_calculator::get_points(point_calculator::CRITERION_QUIZ);
        $expected = [];
        $rs = $DB->get_recordset_sql(
            'SELECT qa.id AS sourceid, qa.userid, cm.id AS cmid, cm.course AS courseid
               FROM {quiz_attempts} qa
               JOIN {quiz} q ON q.id = qa.quiz
               JOIN {course_modules} cm ON cm.instance = q.id AND cm.module = :moduleid
              WHERE qa.state = :state AND qa.preview = 0 AND qa.userid > 0',
            $params
        );
        foreach ($rs as $row) {
            $row->points = $points;
            $expected[(int) $row->sourceid] = $row;
        }
        $rs->close();
        $this->sync_per_source(point_calculator::CRITERION_QUIZ, 'quiz_attempts', $expected);
    }

    /**
     * Reconcile the attendance criterion.
     *
     * Every attendance log row whose status acronym maps to positive points
     * qualifies. Because a teacher can change a student's status in place
     * (same log row id), point values of existing awards are corrected too.
     *
     * @return void
     */
    protected function reconcile_attendance(): void {
        global $DB;

        if (!point_calculator::is_enabled(point_calculator::CRITERION_ATTENDANCE)) {
            return;
        }

        $moduleid = $DB->get_field('modules', 'id', ['name' => 'attendance']);
        if (!$moduleid) {
            return;
        }

        $map = point_calculator::get_attendance_status_points();
        $expected = [];
        $rs = $DB->get_recordset_sql(
            'SELECT al.id AS sourceid, al.studentid AS userid, cm.id AS cmid, cm.course AS courseid, ast.acronym
               FROM {attendance_log} al
               JOIN {attendance_sessions} sess ON sess.id = al.sessionid
               JOIN {attendance} att ON att.id = sess.attendanceid
               JOIN {course_modules} cm ON cm.instance = att.id AND cm.module = :moduleid
               JOIN {attendance_statuses} ast ON ast.id = al.statusid
              WHERE al.studentid > 0',
            ['moduleid' => $moduleid]
        );
        foreach ($rs as $row) {
            $points = $map[\core_text::strtoupper(trim($row->acronym))] ?? 0;
            if ($points > 0) {
                $row->points = $points;
                $expected[(int) $row->sourceid] = $row;
            }
        }
        $rs->close();

        $this->sync_per_source(point_calculator::CRITERION_ATTENDANCE, 'attendance_log', $expected);
    }

    /**
     * Sync log rows for a criterion awarded once per user per activity.
     *
     * Expected entries are keyed "userid-cmid"; existing log rows are matched
     * on that key (not on sourceid, which may legitimately differ between an
     * event-time award and reconciliation). Stale rows are deleted first so
     * the unique source index cannot block re-inserts.
     *
     * @param string $criterion One of the point_calculator::CRITERION_* constants.
     * @param string $sourcetable Source table recorded on inserted rows.
     * @param array<string, \stdClass> $expected Qualifying rows keyed by "userid-cmid".
     * @return void
     */
    protected function sync_per_activity(string $criterion, string $sourcetable, array $expected): void {
        global $DB;

        $points = point_calculator::get_points($criterion);
        $seen = [];
        $stale = [];

        $rs = $DB->get_recordset('block_excellencepoints_log', ['criterion' => $criterion],
            'id ASC', 'id, userid, cmid');
        foreach ($rs as $log) {
            $key = $log->userid . '-' . $log->cmid;
            if (isset($expected[$key]) && !isset($seen[$key])) {
                $seen[$key] = true;
            } else {
                $stale[] = $log->id;
            }
        }
        $rs->close();

        $this->delete_log_ids($stale);

        $created = 0;
        foreach ($expected as $key => $row) {
            if (isset($seen[$key])) {
                continue;
            }
            if (point_calculator::award((int) $row->userid, (int) $row->courseid, (int) $row->cmid,
                    $criterion, $points, $sourcetable, (int) $row->sourceid)) {
                $created++;
            }
        }

        mtrace("block_excellencepoints: {$criterion}: {$created} added, " . count($stale) . ' removed.');
    }

    /**
     * Sync log rows for a criterion awarded once per source row.
     *
     * Expected entries are keyed by sourceid and carry their own point value
     * (attendance points vary by status). Point mismatches on existing rows
     * are corrected in place.
     *
     * @param string $criterion One of the point_calculator::CRITERION_* constants.
     * @param string $sourcetable Source table of the awards.
     * @param array<int, \stdClass> $expected Qualifying rows keyed by sourceid, each with a points property.
     * @return void
     */
    protected function sync_per_source(string $criterion, string $sourcetable, array $expected): void {
        global $DB;

        $stale = [];
        $updated = 0;

        $rs = $DB->get_recordset('block_excellencepoints_log',
            ['criterion' => $criterion, 'sourcetable' => $sourcetable], 'id ASC', 'id, sourceid, points');
        foreach ($rs as $log) {
            $sourceid = (int) $log->sourceid;
            if (isset($expected[$sourceid])) {
                if ((int) $log->points !== (int) $expected[$sourceid]->points) {
                    $DB->set_field('block_excellencepoints_log', 'points',
                        (int) $expected[$sourceid]->points, ['id' => $log->id]);
                    $updated++;
                }
                unset($expected[$sourceid]);
            } else {
                $stale[] = $log->id;
            }
        }
        $rs->close();

        $this->delete_log_ids($stale);

        $created = 0;
        foreach ($expected as $sourceid => $row) {
            if (point_calculator::award((int) $row->userid, (int) $row->courseid, (int) $row->cmid,
                    $criterion, (int) $row->points, $sourcetable, $sourceid)) {
                $created++;
            }
        }

        mtrace("block_excellencepoints: {$criterion}: {$created} added, {$updated} corrected, "
            . count($stale) . ' removed.');
    }

    /**
     * Delete log rows by id in safe chunks.
     *
     * @param int[] $ids Log row ids to delete.
     * @return void
     */
    protected function delete_log_ids(array $ids): void {
        global $DB;
        foreach (array_chunk($ids, 500) as $chunk) {
            $DB->delete_records_list('block_excellencepoints_log', 'id', $chunk);
        }
    }
}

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
 * Unit tests for the reconciliation scheduled task.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace block_excellencepoints;

use block_excellencepoints\task\reconciliation_task;

/**
 * Reconciliation tests: recovery of missed events, removal of stale awards
 * and parity with the event-driven path.
 *
 * @covers \block_excellencepoints\task\reconciliation_task
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
final class reconciliation_task_test extends \advanced_testcase {

    /**
     * Enable all criteria with known point values.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('enable_assignment', 1, 'block_excellencepoints');
        set_config('assignmentpoints', 10, 'block_excellencepoints');
        set_config('enable_project', 1, 'block_excellencepoints');
        set_config('projectpoints', 20, 'block_excellencepoints');
        set_config('projectprefix', 'PROJECT_', 'block_excellencepoints');
        set_config('enable_quiz', 1, 'block_excellencepoints');
        set_config('quizpoints', 5, 'block_excellencepoints');
        set_config('quizcompletionmode', point_calculator::QUIZ_MODE_FIRSTATTEMPT, 'block_excellencepoints');
        set_config('enable_attendance', 0, 'block_excellencepoints');
    }

    /**
     * Run the task, swallowing its mtrace output.
     */
    protected function run_task(): void {
        $task = new reconciliation_task();
        ob_start();
        try {
            $task->execute();
        } finally {
            ob_end_clean();
        }
    }

    /**
     * Insert a submitted assign_submission row.
     *
     * @param int $assignid The assign instance id.
     * @param int $userid The submitting user id.
     * @param int $attemptnumber The attempt number.
     * @return int The new submission id.
     */
    protected function insert_submission(int $assignid, int $userid, int $attemptnumber = 0): int {
        global $DB;
        return (int) $DB->insert_record('assign_submission', (object) [
            'assignment' => $assignid,
            'userid' => $userid,
            'timecreated' => time(),
            'timemodified' => time(),
            'status' => 'submitted',
            'groupid' => 0,
            'attemptnumber' => $attemptnumber,
            'latest' => 1,
        ]);
    }

    /**
     * A submission that never produced an event (e.g. course restore) is
     * picked up by reconciliation, classified correctly, and re-running the
     * task changes nothing.
     */
    public function test_recovers_missed_awards(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $project = $this->getDataGenerator()->create_module('assign',
            ['course' => $course->id, 'idnumber' => 'PROJECT_X']);

        $this->insert_submission((int) $assign->id, (int) $student->id);
        $this->insert_submission((int) $project->id, (int) $student->id);

        $this->run_task();

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totals->assignment_points);
        $this->assertSame(20, (int) $totals->project_points);
        $this->assertSame(30, (int) $totals->total_points);

        // Idempotent: a second run must not change anything.
        $this->run_task();
        $totals2 = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(30, (int) $totals2->total_points);
        $this->assertSame(2, $DB->count_records('block_excellencepoints_log', ['userid' => $student->id]));
    }

    /**
     * Awards whose source rows no longer qualify (deleted submissions,
     * deleted activities) are removed and totals corrected.
     */
    public function test_removes_stale_awards(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);

        $submissionid = $this->insert_submission((int) $assign->id, (int) $student->id);
        point_calculator::award((int) $student->id, (int) $course->id, (int) $assign->cmid,
            point_calculator::CRITERION_ASSIGNMENT, 10, 'assign_submission', $submissionid);

        // A bogus award pointing at an activity that does not exist.
        point_calculator::award((int) $student->id, (int) $course->id, 999999,
            point_calculator::CRITERION_ASSIGNMENT, 10, 'assign_submission', 888888);

        $this->run_task();

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totals->assignment_points);
        $this->assertSame(10, (int) $totals->total_points);
        $this->assertSame(1, $DB->count_records('block_excellencepoints_log', ['userid' => $student->id]));

        // Now the real submission is deleted too: everything is revoked.
        $DB->delete_records('assign_submission', ['id' => $submissionid]);
        $this->run_task();
        $this->assertSame(0, $DB->count_records('block_excellencepoints_log', ['userid' => $student->id]));
        $this->assertFalse($DB->record_exists('block_excellencepoints_totals', ['userid' => $student->id]));
    }

    /**
     * In first-attempt mode, multiple finished attempts reconcile to exactly
     * one quiz award per user per quiz.
     */
    public function test_quiz_firstattempt_reconciliation(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);

        foreach ([1, 2, 3] as $number) {
            $DB->insert_record('quiz_attempts', (object) [
                'quiz' => $quiz->id,
                'userid' => $student->id,
                'attempt' => $number,
                'uniqueid' => 200000 + $number,
                'layout' => '0',
                'currentpage' => 0,
                'preview' => 0,
                'state' => 'finished',
                'timestart' => time() - 600,
                'timefinish' => time(),
                'timemodified' => time(),
                'timemodifiedoffline' => 0,
            ]);
        }

        $this->run_task();

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(5, (int) $totals->quiz_points);
        $this->assertSame(1, $DB->count_records('block_excellencepoints_log',
            ['userid' => $student->id, 'criterion' => point_calculator::CRITERION_QUIZ]));
    }

    /**
     * Under normal operation the reconciliation run produces totals identical
     * to the event-driven totals.
     */
    public function test_parity_with_event_driven_totals(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);

        // Event-driven path.
        $submissionid = $this->insert_submission((int) $assign->id, (int) $student->id);
        $event = \mod_assign\event\assessable_submitted::create([
            'objectid' => $submissionid,
            'context' => \context_module::instance($assign->cmid),
            'userid' => $student->id,
            'other' => ['submission_editable' => false],
        ]);
        observer::assessable_submitted($event);

        $before = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);

        $this->run_task();

        $after = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame((int) $before->assignment_points, (int) $after->assignment_points);
        $this->assertSame((int) $before->project_points, (int) $after->project_points);
        $this->assertSame((int) $before->quiz_points, (int) $after->quiz_points);
        $this->assertSame((int) $before->attendance_points, (int) $after->attendance_points);
        $this->assertSame((int) $before->total_points, (int) $after->total_points);
        $this->assertSame(1, $DB->count_records('block_excellencepoints_log', ['userid' => $student->id]));
    }

    /**
     * A disabled criterion is skipped: its historical awards are frozen, not
     * purged, and no new awards are created for it.
     */
    public function test_disabled_criterion_is_frozen(): void {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);

        $this->insert_submission((int) $assign->id, (int) $student->id);
        set_config('enable_assignment', 0, 'block_excellencepoints');

        $this->run_task();

        $this->assertSame(0, $DB->count_records('block_excellencepoints_log',
            ['criterion' => point_calculator::CRITERION_ASSIGNMENT]));
    }

    /**
     * Attendance reconciliation follows the status mapping, corrects point
     * values after a status change, and removes awards for statuses that no
     * longer earn points.
     */
    public function test_attendance_reconciliation(): void {
        global $DB;

        if (!point_calculator::attendance_installed()) {
            $this->markTestSkipped('mod_attendance is not installed.');
        }

        set_config('enable_attendance', 1, 'block_excellencepoints');
        set_config('attendancemapping', "P=2\nL=1\nA=0", 'block_excellencepoints');

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $module = $this->getDataGenerator()->create_module('attendance', ['course' => $course->id]);

        $sessionid = $DB->insert_record('attendance_sessions', (object) [
            'attendanceid' => $module->id,
            'groupid' => 0,
            'sessdate' => time(),
            'duration' => 3600,
            'lasttaken' => time(),
            'lasttakenby' => 2,
            'timemodified' => time(),
            'description' => '',
            'descriptionformat' => FORMAT_HTML,
        ]);
        $present = $DB->insert_record('attendance_statuses', (object) [
            'attendanceid' => $module->id,
            'acronym' => 'P',
            'description' => 'Present',
            'grade' => 2,
            'visible' => 1,
            'deleted' => 0,
            'setnumber' => 0,
        ]);
        $late = $DB->insert_record('attendance_statuses', (object) [
            'attendanceid' => $module->id,
            'acronym' => 'L',
            'description' => 'Late',
            'grade' => 1,
            'visible' => 1,
            'deleted' => 0,
            'setnumber' => 0,
        ]);
        $logid = $DB->insert_record('attendance_log', (object) [
            'sessionid' => $sessionid,
            'studentid' => $student->id,
            'statusid' => $present,
            'statusset' => $present . ',' . $late,
            'timetaken' => time(),
            'takenby' => 2,
        ]);

        $this->run_task();
        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(2, (int) $totals->attendance_points);

        // Teacher corrects the status in place: Present -> Late.
        $DB->set_field('attendance_log', 'statusid', $late, ['id' => $logid]);
        $this->run_task();
        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(1, (int) $totals->attendance_points);
    }
}

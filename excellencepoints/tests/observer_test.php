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
 * Unit tests for the event observers.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace block_excellencepoints;

/**
 * Observer tests: classification, idempotency and configuration toggles.
 *
 * @covers \block_excellencepoints\observer
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
final class observer_test extends \advanced_testcase {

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
        set_config('enable_attendance', 1, 'block_excellencepoints');
        set_config('attendancemapping', "P=2\nL=1\nA=0", 'block_excellencepoints');
    }

    /**
     * Create a course, student and assignment; return them with a submitted
     * submission row and the corresponding assessable_submitted event.
     *
     * @param string $idnumber Course-module ID number for the assignment.
     * @return array [course, student, module, submission, event]
     */
    protected function prepare_assign_submission(string $idnumber = ''): array {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $module = $this->getDataGenerator()->create_module('assign',
            ['course' => $course->id, 'idnumber' => $idnumber]);

        $submission = (object) [
            'assignment' => $module->id,
            'userid' => $student->id,
            'timecreated' => time(),
            'timemodified' => time(),
            'status' => 'submitted',
            'groupid' => 0,
            'attemptnumber' => 0,
            'latest' => 1,
        ];
        $submission->id = $DB->insert_record('assign_submission', $submission);

        $event = \mod_assign\event\assessable_submitted::create([
            'objectid' => $submission->id,
            'context' => \context_module::instance($module->cmid),
            'userid' => $student->id,
            'other' => ['submission_editable' => false],
        ]);

        return [$course, $student, $module, $submission, $event];
    }

    /**
     * An assignment submission awards assignment points once.
     */
    public function test_assign_submission_awards_points(): void {
        global $DB;

        [, $student, , , $event] = $this->prepare_assign_submission();
        observer::assessable_submitted($event);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totals->assignment_points);
        $this->assertSame(10, (int) $totals->total_points);
    }

    /**
     * The same event fired twice must not duplicate points.
     */
    public function test_assign_duplicate_event_is_ignored(): void {
        global $DB;

        [, $student, , , $event] = $this->prepare_assign_submission();
        observer::assessable_submitted($event);
        observer::assessable_submitted($event);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totals->total_points);
        $this->assertSame(1, $DB->count_records('block_excellencepoints_log', ['userid' => $student->id]));
    }

    /**
     * A resubmission (new submission row, new event) still only earns one
     * award per user per assignment.
     */
    public function test_assign_resubmission_not_double_counted(): void {
        global $DB;

        [, $student, $module, , $event] = $this->prepare_assign_submission();
        observer::assessable_submitted($event);

        // Reopened attempt: a second submission row with a new id.
        $resubmission = (object) [
            'assignment' => $module->id,
            'userid' => $student->id,
            'timecreated' => time(),
            'timemodified' => time(),
            'status' => 'submitted',
            'groupid' => 0,
            'attemptnumber' => 1,
            'latest' => 1,
        ];
        $resubmission->id = $DB->insert_record('assign_submission', $resubmission);
        $event2 = \mod_assign\event\assessable_submitted::create([
            'objectid' => $resubmission->id,
            'context' => \context_module::instance($module->cmid),
            'userid' => $student->id,
            'other' => ['submission_editable' => false],
        ]);
        observer::assessable_submitted($event2);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totals->total_points);
    }

    /**
     * An assignment whose ID number matches the prefix is a project.
     */
    public function test_project_prefix_classification(): void {
        global $DB;

        [, $student, , , $event] = $this->prepare_assign_submission('PROJECT_SCIENCE1');
        observer::assessable_submitted($event);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(0, (int) $totals->assignment_points);
        $this->assertSame(20, (int) $totals->project_points);
        $this->assertSame(20, (int) $totals->total_points);
    }

    /**
     * A disabled criterion awards nothing, and does not fall through to
     * another criterion.
     */
    public function test_disabled_criterion_awards_nothing(): void {
        global $DB;

        set_config('enable_project', 0, 'block_excellencepoints');
        [, $student, , , $event] = $this->prepare_assign_submission('PROJECT_SCIENCE1');
        observer::assessable_submitted($event);

        $this->assertFalse($DB->record_exists('block_excellencepoints_totals', ['userid' => $student->id]));
    }

    /**
     * Create a course, student and quiz; return a finished attempt row and
     * its attempt_submitted event.
     *
     * @param int $attemptnumber The attempt sequence number.
     * @param \stdClass|null $course Reuse an existing course/quiz context.
     * @param \stdClass|null $student Reuse an existing student.
     * @param \stdClass|null $module Reuse an existing quiz module.
     * @return array [course, student, module, attempt, event]
     */
    protected function prepare_quiz_attempt(int $attemptnumber = 1, ?\stdClass $course = null,
            ?\stdClass $student = null, ?\stdClass $module = null): array {
        global $DB;

        if ($course === null) {
            $course = $this->getDataGenerator()->create_course();
            $student = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
            $module = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        }

        $attempt = (object) [
            'quiz' => $module->id,
            'userid' => $student->id,
            'attempt' => $attemptnumber,
            'uniqueid' => 100000 + $attemptnumber + (int) $module->id * 100,
            'layout' => '0',
            'currentpage' => 0,
            'preview' => 0,
            'state' => 'finished',
            'timestart' => time() - 600,
            'timefinish' => time(),
            'timemodified' => time(),
            'timemodifiedoffline' => 0,
        ];
        $attempt->id = $DB->insert_record('quiz_attempts', $attempt);

        $event = \mod_quiz\event\attempt_submitted::create([
            'objectid' => $attempt->id,
            'context' => \context_module::instance($module->cmid),
            'relateduserid' => $student->id,
            'other' => ['submitterid' => $student->id, 'quizid' => $module->id],
        ]);

        return [$course, $student, $module, $attempt, $event];
    }

    /**
     * A finished quiz attempt awards quiz points, and a duplicate event does
     * not double-count.
     */
    public function test_quiz_attempt_awards_points_once(): void {
        global $DB;

        [, $student, , , $event] = $this->prepare_quiz_attempt();
        observer::quiz_attempt_submitted($event);
        observer::quiz_attempt_submitted($event);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(5, (int) $totals->quiz_points);
        $this->assertSame(5, (int) $totals->total_points);
    }

    /**
     * In first-attempt mode a second finished attempt earns nothing; in
     * any-attempt mode it earns again.
     */
    public function test_quiz_completion_modes(): void {
        global $DB;

        [$course, $student, $module, , $event1] = $this->prepare_quiz_attempt(1);
        observer::quiz_attempt_submitted($event1);

        [, , , , $event2] = $this->prepare_quiz_attempt(2, $course, $student, $module);
        observer::quiz_attempt_submitted($event2);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(5, (int) $totals->quiz_points);

        set_config('quizcompletionmode', point_calculator::QUIZ_MODE_ANYATTEMPT, 'block_excellencepoints');
        [, , , , $event3] = $this->prepare_quiz_attempt(3, $course, $student, $module);
        observer::quiz_attempt_submitted($event3);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $student->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totals->quiz_points);
    }

    /**
     * Teacher previews never earn points.
     */
    public function test_quiz_preview_is_ignored(): void {
        global $DB;

        [, $student, , $attempt, $event] = $this->prepare_quiz_attempt();
        $DB->set_field('quiz_attempts', 'preview', 1, ['id' => $attempt->id]);
        observer::quiz_attempt_submitted($event);

        $this->assertFalse($DB->record_exists('block_excellencepoints_totals', ['userid' => $student->id]));
    }

    /**
     * Attendance session processing awards mapped points per student and is
     * idempotent when the session is re-taken.
     */
    public function test_attendance_session_processing(): void {
        global $DB;

        if (!point_calculator::attendance_installed()) {
            $this->markTestSkipped('mod_attendance is not installed.');
        }

        $course = $this->getDataGenerator()->create_course();
        $studenta = $this->getDataGenerator()->create_user();
        $studentb = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($studenta->id, $course->id, 'student');
        $this->getDataGenerator()->enrol_user($studentb->id, $course->id, 'student');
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
        $absent = $DB->insert_record('attendance_statuses', (object) [
            'attendanceid' => $module->id,
            'acronym' => 'A',
            'description' => 'Absent',
            'grade' => 0,
            'visible' => 1,
            'deleted' => 0,
            'setnumber' => 0,
        ]);
        $DB->insert_record('attendance_log', (object) [
            'sessionid' => $sessionid,
            'studentid' => $studenta->id,
            'statusid' => $present,
            'statusset' => $present . ',' . $absent,
            'timetaken' => time(),
            'takenby' => 2,
        ]);
        $DB->insert_record('attendance_log', (object) [
            'sessionid' => $sessionid,
            'studentid' => $studentb->id,
            'statusid' => $absent,
            'statusset' => $present . ',' . $absent,
            'timetaken' => time(),
            'takenby' => 2,
        ]);

        observer::process_attendance_session($sessionid, $module->cmid, $course->id);
        // Session re-taken: must not double-count.
        observer::process_attendance_session($sessionid, $module->cmid, $course->id);

        $totalsa = $DB->get_record('block_excellencepoints_totals', ['userid' => $studenta->id], '*', MUST_EXIST);
        $this->assertSame(2, (int) $totalsa->attendance_points);
        $this->assertSame(2, (int) $totalsa->total_points);

        // Absent maps to 0 points: no award at all.
        $this->assertFalse($DB->record_exists('block_excellencepoints_totals', ['userid' => $studentb->id]));
    }
}

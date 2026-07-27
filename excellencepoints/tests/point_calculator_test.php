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
 * Unit tests for the point calculator.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace block_excellencepoints;

/**
 * Tests for award idempotency, totals aggregation and configuration parsing.
 *
 * @covers \block_excellencepoints\point_calculator
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
final class point_calculator_test extends \advanced_testcase {

    /**
     * Awarding points creates a log row and aggregates into totals.
     */
    public function test_award_updates_totals(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $result = point_calculator::award((int) $user->id, 2, 5,
            point_calculator::CRITERION_ASSIGNMENT, 10, 'assign_submission', 101);
        $this->assertTrue($result);

        $result = point_calculator::award((int) $user->id, 2, 6,
            point_calculator::CRITERION_QUIZ, 5, 'quiz_attempts', 55);
        $this->assertTrue($result);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $user->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totals->assignment_points);
        $this->assertSame(5, (int) $totals->quiz_points);
        $this->assertSame(0, (int) $totals->project_points);
        $this->assertSame(0, (int) $totals->attendance_points);
        $this->assertSame(15, (int) $totals->total_points);

        $this->assertSame(2, $DB->count_records('block_excellencepoints_log', ['userid' => $user->id]));
    }

    /**
     * The same source action can never be counted twice.
     */
    public function test_award_is_idempotent(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $first = point_calculator::award((int) $user->id, 2, 5,
            point_calculator::CRITERION_ASSIGNMENT, 10, 'assign_submission', 101);
        $second = point_calculator::award((int) $user->id, 2, 5,
            point_calculator::CRITERION_ASSIGNMENT, 10, 'assign_submission', 101);

        $this->assertTrue($first);
        $this->assertFalse($second);

        $totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $user->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totals->total_points);
        $this->assertSame(1, $DB->count_records('block_excellencepoints_log', []));
    }

    /**
     * Zero or negative point awards are ignored entirely.
     */
    public function test_award_ignores_non_positive_points(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $this->assertFalse(point_calculator::award((int) $user->id, 2, 5,
            point_calculator::CRITERION_ASSIGNMENT, 0, 'assign_submission', 101));
        $this->assertFalse(point_calculator::award((int) $user->id, 2, 5,
            point_calculator::CRITERION_ASSIGNMENT, -3, 'assign_submission', 102));

        $this->assertSame(0, $DB->count_records('block_excellencepoints_log', []));
        $this->assertSame(0, $DB->count_records('block_excellencepoints_totals', []));
    }

    /**
     * has_award() reports an existing award for a user and activity.
     */
    public function test_has_award(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $this->assertFalse(point_calculator::has_award(point_calculator::CRITERION_PROJECT, (int) $user->id, 7));
        point_calculator::award((int) $user->id, 2, 7,
            point_calculator::CRITERION_PROJECT, 20, 'assign_submission', 300);
        $this->assertTrue(point_calculator::has_award(point_calculator::CRITERION_PROJECT, (int) $user->id, 7));
        $this->assertFalse(point_calculator::has_award(point_calculator::CRITERION_PROJECT, (int) $user->id, 8));
    }

    /**
     * rebuild_totals() corrects tampered rows, inserts missing rows and
     * removes rows with no backing log entries.
     */
    public function test_rebuild_totals(): void {
        global $DB;
        $this->resetAfterTest();
        $usera = $this->getDataGenerator()->create_user();
        $userb = $this->getDataGenerator()->create_user();
        $userc = $this->getDataGenerator()->create_user();

        point_calculator::award((int) $usera->id, 2, 5,
            point_calculator::CRITERION_ASSIGNMENT, 10, 'assign_submission', 101);
        point_calculator::award((int) $usera->id, 2, 6,
            point_calculator::CRITERION_ATTENDANCE, 2, 'attendance_log', 900);
        point_calculator::award((int) $userb->id, 2, 5,
            point_calculator::CRITERION_ASSIGNMENT, 10, 'assign_submission', 102);

        // Tamper with user A's totals, delete user B's row entirely, and give
        // user C a totals row with no log entries behind it.
        $DB->set_field('block_excellencepoints_totals', 'total_points', 999, ['userid' => $usera->id]);
        $DB->delete_records('block_excellencepoints_totals', ['userid' => $userb->id]);
        $DB->insert_record('block_excellencepoints_totals', (object) [
            'userid' => $userc->id,
            'assignment_points' => 50,
            'project_points' => 0,
            'quiz_points' => 0,
            'attendance_points' => 0,
            'total_points' => 50,
            'timemodified' => time(),
        ]);

        point_calculator::rebuild_totals();

        $totalsa = $DB->get_record('block_excellencepoints_totals', ['userid' => $usera->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totalsa->assignment_points);
        $this->assertSame(2, (int) $totalsa->attendance_points);
        $this->assertSame(12, (int) $totalsa->total_points);

        $totalsb = $DB->get_record('block_excellencepoints_totals', ['userid' => $userb->id], '*', MUST_EXIST);
        $this->assertSame(10, (int) $totalsb->total_points);

        $this->assertFalse($DB->record_exists('block_excellencepoints_totals', ['userid' => $userc->id]));
    }

    /**
     * The attendance mapping setting parses forgivingly and matches
     * case-insensitively.
     */
    public function test_attendance_mapping_parsing(): void {
        $this->resetAfterTest();
        set_config('attendancemapping', "P = 2\nl=1\n\nnot a mapping line\nE=x\nA=0", 'block_excellencepoints');

        $map = point_calculator::get_attendance_status_points();
        $this->assertSame(2, $map['P']);
        $this->assertSame(1, $map['L']);
        $this->assertSame(0, $map['E']);
        $this->assertSame(0, $map['A']);
        $this->assertArrayNotHasKey('NOT A MAPPING LINE', $map);
    }

    /**
     * Project detection follows the configured prefix, case-insensitively.
     */
    public function test_is_project_idnumber(): void {
        $this->resetAfterTest();
        set_config('projectprefix', 'PROJECT_', 'block_excellencepoints');

        $this->assertTrue(point_calculator::is_project_idnumber('PROJECT_ROBOT1'));
        $this->assertTrue(point_calculator::is_project_idnumber('project_robot1'));
        $this->assertFalse(point_calculator::is_project_idnumber('HOMEWORK_3'));
        $this->assertFalse(point_calculator::is_project_idnumber(''));

        set_config('projectprefix', '', 'block_excellencepoints');
        $this->assertFalse(point_calculator::is_project_idnumber('PROJECT_ROBOT1'));
    }

    /**
     * The quiz completion mode defaults safely to first attempt.
     */
    public function test_quiz_completion_mode(): void {
        $this->resetAfterTest();

        $this->assertSame(point_calculator::QUIZ_MODE_FIRSTATTEMPT, point_calculator::get_quiz_completion_mode());

        set_config('quizcompletionmode', 'anyattempt', 'block_excellencepoints');
        $this->assertSame(point_calculator::QUIZ_MODE_ANYATTEMPT, point_calculator::get_quiz_completion_mode());

        set_config('quizcompletionmode', 'garbage', 'block_excellencepoints');
        $this->assertSame(point_calculator::QUIZ_MODE_FIRSTATTEMPT, point_calculator::get_quiz_completion_mode());
    }
}

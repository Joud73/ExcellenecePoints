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
 * Point calculation and award logic for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace block_excellencepoints;

/**
 * Core award logic: configuration accessors, idempotent award writes and
 * totals aggregation. All writes go through here so the observer and the
 * reconciliation task share exactly the same rules.
 *
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class point_calculator {

    /** @var string Criterion: ordinary assignment submission. */
    public const CRITERION_ASSIGNMENT = 'assignment';

    /** @var string Criterion: project submission (assignment with a matching ID number prefix). */
    public const CRITERION_PROJECT = 'project';

    /** @var string Criterion: quiz completion. */
    public const CRITERION_QUIZ = 'quiz';

    /** @var string Criterion: attendance status. */
    public const CRITERION_ATTENDANCE = 'attendance';

    /** @var string[] All criteria in display order. */
    public const CRITERIA = [
        self::CRITERION_ASSIGNMENT,
        self::CRITERION_PROJECT,
        self::CRITERION_QUIZ,
        self::CRITERION_ATTENDANCE,
    ];

    /** @var string Quiz mode: only the first finished attempt per quiz earns points. */
    public const QUIZ_MODE_FIRSTATTEMPT = 'firstattempt';

    /** @var string Quiz mode: every finished attempt earns points. */
    public const QUIZ_MODE_ANYATTEMPT = 'anyattempt';

    /** @var int[] Shipped default points per criterion, used when config is unset. */
    public const DEFAULT_POINTS = [
        self::CRITERION_ASSIGNMENT => 10,
        self::CRITERION_PROJECT => 20,
        self::CRITERION_QUIZ => 5,
    ];

    /** @var string Shipped default project ID number prefix. */
    public const DEFAULT_PROJECT_PREFIX = 'PROJECT_';

    /** @var string Shipped default attendance mapping. */
    public const DEFAULT_ATTENDANCE_MAPPING = "P=2\nL=1\nE=1\nA=0";

    /**
     * Is mod_attendance installed on this site?
     *
     * @return bool
     */
    public static function attendance_installed(): bool {
        return \core_plugin_manager::instance()->get_plugin_info('mod_attendance') !== null;
    }

    /**
     * May this user view their excellence points?
     *
     * The block is strictly student-facing: site admins and staff (users
     * holding any manager, course creator or teacher archetype role) never
     * see points. Every other logged-in user is presumed to be a student —
     * deliberately permissive so that custom student roles and test accounts
     * without enrolments still see the block.
     *
     * @param int $userid The user id.
     * @return bool
     */
    public static function can_view_points(int $userid): bool {
        global $DB;

        if (is_siteadmin($userid)) {
            return false;
        }

        $staffroles = $DB->get_fieldset_select('role', 'id',
            "archetype IN ('manager', 'coursecreator', 'editingteacher', 'teacher')");
        if ($staffroles) {
            [$insql, $params] = $DB->get_in_or_equal($staffroles, SQL_PARAMS_NAMED);
            $params['userid'] = $userid;
            if ($DB->record_exists_select('role_assignments', "userid = :userid AND roleid {$insql}", $params)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Is a criterion enabled in the plugin settings?
     *
     * The attendance criterion additionally requires mod_attendance to be
     * installed; without it the criterion degrades gracefully to disabled.
     *
     * @param string $criterion One of the CRITERION_* constants.
     * @return bool
     */
    public static function is_enabled(string $criterion): bool {
        if ($criterion === self::CRITERION_ATTENDANCE && !self::attendance_installed()) {
            return false;
        }
        $value = get_config('block_excellencepoints', 'enable_' . $criterion);
        // Unset config (settings page never saved, e.g. right after an
        // upgrade-path install) falls back to the shipped default: enabled.
        return ($value === false) ? true : (bool) $value;
    }

    /**
     * Points configured for one award of the given criterion.
     *
     * Not meaningful for attendance (see get_attendance_status_points()).
     *
     * @param string $criterion One of the CRITERION_* constants.
     * @return int
     */
    public static function get_points(string $criterion): int {
        $value = get_config('block_excellencepoints', $criterion . 'points');
        if ($value === false) {
            return self::DEFAULT_POINTS[$criterion] ?? 0;
        }
        return (int) $value;
    }

    /**
     * The configured course-module ID number prefix identifying projects.
     *
     * @return string Empty string means project detection is off.
     */
    public static function get_project_prefix(): string {
        $value = get_config('block_excellencepoints', 'projectprefix');
        if ($value === false) {
            return self::DEFAULT_PROJECT_PREFIX;
        }
        return trim((string) $value);
    }

    /**
     * Does a course-module ID number identify a project?
     *
     * @param string $idnumber The course_modules.idnumber value.
     * @return bool
     */
    public static function is_project_idnumber(string $idnumber): bool {
        $prefix = self::get_project_prefix();
        if ($prefix === '' || $idnumber === '') {
            return false;
        }
        return strncasecmp($idnumber, $prefix, strlen($prefix)) === 0;
    }

    /**
     * The configured quiz completion mode.
     *
     * @return string One of the QUIZ_MODE_* constants; defaults to first attempt.
     */
    public static function get_quiz_completion_mode(): string {
        $mode = (string) get_config('block_excellencepoints', 'quizcompletionmode');
        return ($mode === self::QUIZ_MODE_ANYATTEMPT) ? self::QUIZ_MODE_ANYATTEMPT : self::QUIZ_MODE_FIRSTATTEMPT;
    }

    /**
     * Parse the attendance status mapping setting into acronym => points.
     *
     * The setting holds one "ACRONYM=points" pair per line. Acronyms are
     * matched case-insensitively and are course-agnostic (the same acronym in
     * any course maps to the same points).
     *
     * @return array<string, int> Upper-cased acronym => points.
     */
    public static function get_attendance_status_points(): array {
        $raw = get_config('block_excellencepoints', 'attendancemapping');
        if ($raw === false) {
            $raw = self::DEFAULT_ATTENDANCE_MAPPING;
        }
        $raw = (string) $raw;
        $map = [];
        foreach (preg_split('/\R/u', $raw) as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '=') === false) {
                continue;
            }
            [$acronym, $points] = explode('=', $line, 2);
            $acronym = \core_text::strtoupper(trim($acronym));
            if ($acronym !== '') {
                $map[$acronym] = (int) trim($points);
            }
        }
        return $map;
    }

    /**
     * Has this user already been awarded this criterion for this activity?
     *
     * Used to enforce one award per user per activity (assignments, projects
     * and quizzes in first-attempt mode).
     *
     * @param string $criterion One of the CRITERION_* constants.
     * @param int $userid The user id.
     * @param int $cmid The course module id.
     * @return bool
     */
    public static function has_award(string $criterion, int $userid, int $cmid): bool {
        global $DB;
        return $DB->record_exists('block_excellencepoints_log', [
            'criterion' => $criterion,
            'userid' => $userid,
            'cmid' => $cmid,
        ]);
    }

    /**
     * Award points idempotently.
     *
     * Inserts one audit row into the log table and increments the user's
     * aggregated totals. The unique index (criterion, sourceid, sourcetable)
     * guarantees a given source action is only ever counted once, no matter
     * how many times its event fires.
     *
     * @param int $userid The user receiving the points.
     * @param int $courseid The course the action happened in.
     * @param int $cmid The course module id.
     * @param string $criterion One of the CRITERION_* constants.
     * @param int $points Points to award; non-positive values are ignored.
     * @param string $sourcetable Source table name (without prefix).
     * @param int $sourceid Id of the source row.
     * @return bool True if points were awarded, false if skipped (duplicate or no points).
     */
    public static function award(int $userid, int $courseid, int $cmid, string $criterion, int $points,
            string $sourcetable, int $sourceid): bool {
        global $DB;

        if ($userid <= 0 || $points <= 0) {
            return false;
        }

        $conditions = ['criterion' => $criterion, 'sourceid' => $sourceid, 'sourcetable' => $sourcetable];
        if ($DB->record_exists('block_excellencepoints_log', $conditions)) {
            return false;
        }

        $log = (object) [
            'userid' => $userid,
            'courseid' => $courseid,
            'cmid' => $cmid,
            'criterion' => $criterion,
            'points' => $points,
            'sourcetable' => $sourcetable,
            'sourceid' => $sourceid,
            'timecreated' => time(),
        ];

        try {
            $DB->insert_record('block_excellencepoints_log', $log);
        } catch (\dml_write_exception $e) {
            // A concurrent process hit the unique index first: not an error.
            if ($DB->record_exists('block_excellencepoints_log', $conditions)) {
                return false;
            }
            throw $e;
        }

        self::add_to_totals($userid, $criterion, $points);
        return true;
    }

    /**
     * Increment a user's aggregated totals row.
     *
     * @param int $userid The user id.
     * @param string $criterion One of the CRITERION_* constants.
     * @param int $points Points to add.
     * @return void
     */
    protected static function add_to_totals(int $userid, string $criterion, int $points): void {
        global $DB;

        $field = $criterion . '_points';
        if ($totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $userid])) {
            $totals->$field += $points;
            $totals->total_points += $points;
            $totals->timemodified = time();
            $DB->update_record('block_excellencepoints_totals', $totals);
            return;
        }

        $totals = self::empty_totals_record($userid);
        $totals->$field = $points;
        $totals->total_points = $points;
        try {
            $DB->insert_record('block_excellencepoints_totals', $totals);
        } catch (\dml_write_exception $e) {
            // A concurrent process created the row first: fall back to update.
            if ($existing = $DB->get_record('block_excellencepoints_totals', ['userid' => $userid])) {
                $existing->$field += $points;
                $existing->total_points += $points;
                $existing->timemodified = time();
                $DB->update_record('block_excellencepoints_totals', $existing);
                return;
            }
            throw $e;
        }
    }

    /**
     * Rebuild the totals table from the log table.
     *
     * The log is the intermediate source of truth; this recomputes every
     * user's aggregates from it, inserting, updating and deleting totals rows
     * as needed. Called by the reconciliation task after the log itself has
     * been synced against the activity source tables.
     *
     * @param int|null $userid Restrict the rebuild to one user, or null for everyone.
     * @return void
     */
    public static function rebuild_totals(?int $userid = null): void {
        global $DB;

        $where = '';
        $params = [];
        if ($userid !== null) {
            $where = ' WHERE userid = :userid';
            $params['userid'] = $userid;
        }

        // Aggregate the log: userid => criterion => points.
        $sums = [];
        $rs = $DB->get_recordset_sql(
            'SELECT userid, criterion, SUM(points) AS points
               FROM {block_excellencepoints_log}' . $where . '
           GROUP BY userid, criterion',
            $params
        );
        foreach ($rs as $row) {
            $sums[(int) $row->userid][$row->criterion] = (int) $row->points;
        }
        $rs->close();

        // Sync existing totals rows.
        $conditions = ($userid !== null) ? ['userid' => $userid] : [];
        $todelete = [];
        $rs = $DB->get_recordset('block_excellencepoints_totals', $conditions);
        foreach ($rs as $existing) {
            $uid = (int) $existing->userid;
            if (!isset($sums[$uid])) {
                $todelete[] = $existing->id;
                continue;
            }
            $expected = self::empty_totals_record($uid);
            self::fill_totals_record($expected, $sums[$uid]);
            unset($sums[$uid]);

            if ((int) $existing->assignment_points !== $expected->assignment_points
                    || (int) $existing->project_points !== $expected->project_points
                    || (int) $existing->quiz_points !== $expected->quiz_points
                    || (int) $existing->attendance_points !== $expected->attendance_points
                    || (int) $existing->total_points !== $expected->total_points) {
                $expected->id = $existing->id;
                $DB->update_record('block_excellencepoints_totals', $expected);
            }
        }
        $rs->close();

        foreach (array_chunk($todelete, 500) as $chunk) {
            $DB->delete_records_list('block_excellencepoints_totals', 'id', $chunk);
        }

        // Insert rows for users who had no totals row yet.
        foreach ($sums as $uid => $bycriterion) {
            $record = self::empty_totals_record($uid);
            self::fill_totals_record($record, $bycriterion);
            $DB->insert_record('block_excellencepoints_totals', $record);
        }
    }

    /**
     * Build a zeroed totals record for a user.
     *
     * @param int $userid The user id.
     * @return \stdClass
     */
    protected static function empty_totals_record(int $userid): \stdClass {
        return (object) [
            'userid' => $userid,
            'assignment_points' => 0,
            'project_points' => 0,
            'quiz_points' => 0,
            'attendance_points' => 0,
            'total_points' => 0,
            'timemodified' => time(),
        ];
    }

    /**
     * Fill a totals record from a criterion => points map.
     *
     * @param \stdClass $record A totals record (modified in place).
     * @param array<string, int> $bycriterion Criterion => summed points.
     * @return void
     */
    protected static function fill_totals_record(\stdClass $record, array $bycriterion): void {
        $total = 0;
        foreach (self::CRITERIA as $criterion) {
            $points = $bycriterion[$criterion] ?? 0;
            $record->{$criterion . '_points'} = $points;
            $total += $points;
        }
        $record->total_points = $total;
    }
}

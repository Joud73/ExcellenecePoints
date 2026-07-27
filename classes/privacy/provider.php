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
 * Privacy API implementation for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

namespace block_excellencepoints\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: both plugin tables hold personal data keyed by user id,
 * stored against the user context.
 *
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Describe the personal data stored by this plugin.
     *
     * @param collection $collection The metadata collection to extend.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('block_excellencepoints_totals', [
            'userid' => 'privacy:metadata:totals:userid',
            'assignment_points' => 'privacy:metadata:totals:assignmentpoints',
            'project_points' => 'privacy:metadata:totals:projectpoints',
            'quiz_points' => 'privacy:metadata:totals:quizpoints',
            'attendance_points' => 'privacy:metadata:totals:attendancepoints',
            'total_points' => 'privacy:metadata:totals:totalpoints',
            'timemodified' => 'privacy:metadata:totals:timemodified',
        ], 'privacy:metadata:totals');

        $collection->add_database_table('block_excellencepoints_log', [
            'userid' => 'privacy:metadata:log:userid',
            'courseid' => 'privacy:metadata:log:courseid',
            'cmid' => 'privacy:metadata:log:cmid',
            'criterion' => 'privacy:metadata:log:criterion',
            'points' => 'privacy:metadata:log:points',
            'sourcetable' => 'privacy:metadata:log:sourcetable',
            'sourceid' => 'privacy:metadata:log:sourceid',
            'timecreated' => 'privacy:metadata:log:timecreated',
        ], 'privacy:metadata:log');

        return $collection;
    }

    /**
     * Find the contexts holding data for a user (their own user context).
     *
     * @param int $userid The user id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = 'SELECT c.id
                  FROM {context} c
                 WHERE c.contextlevel = :contextlevel
                   AND c.instanceid = :userid
                   AND (EXISTS (SELECT 1 FROM {block_excellencepoints_totals} t WHERE t.userid = c.instanceid)
                     OR EXISTS (SELECT 1 FROM {block_excellencepoints_log} l WHERE l.userid = c.instanceid))';
        $contextlist->add_from_sql($sql, ['contextlevel' => CONTEXT_USER, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Find the users holding data within a context.
     *
     * @param userlist $userlist The userlist to populate.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_user) {
            return;
        }
        $userlist->add_from_sql('userid',
            'SELECT userid FROM {block_excellencepoints_totals} WHERE userid = :userid',
            ['userid' => $context->instanceid]);
        $userlist->add_from_sql('userid',
            'SELECT userid FROM {block_excellencepoints_log} WHERE userid = :userid',
            ['userid' => $context->instanceid]);
    }

    /**
     * Export all excellence points data for the approved contexts of a user.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_user || (int) $context->instanceid !== $userid) {
                continue;
            }

            $subcontext = [get_string('pluginname', 'block_excellencepoints')];

            if ($totals = $DB->get_record('block_excellencepoints_totals', ['userid' => $userid])) {
                writer::with_context($context)->export_data($subcontext, (object) [
                    'assignmentpoints' => (int) $totals->assignment_points,
                    'projectpoints' => (int) $totals->project_points,
                    'quizpoints' => (int) $totals->quiz_points,
                    'attendancepoints' => (int) $totals->attendance_points,
                    'totalpoints' => (int) $totals->total_points,
                    'timemodified' => transform::datetime($totals->timemodified),
                ]);
            }

            $logs = $DB->get_records('block_excellencepoints_log', ['userid' => $userid], 'timecreated ASC');
            if ($logs) {
                $entries = array_values(array_map(static function (\stdClass $log): \stdClass {
                    return (object) [
                        'courseid' => (int) $log->courseid,
                        'cmid' => (int) $log->cmid,
                        'criterion' => $log->criterion,
                        'points' => (int) $log->points,
                        'sourcetable' => $log->sourcetable,
                        'sourceid' => (int) $log->sourceid,
                        'timecreated' => transform::datetime($log->timecreated),
                    ];
                }, $logs));
                writer::with_context($context)->export_data(
                    array_merge($subcontext, [get_string('privacy:export:log', 'block_excellencepoints')]),
                    (object) ['awards' => $entries]
                );
            }
        }
    }

    /**
     * Delete all data for all users in a context.
     *
     * @param \context $context The context to purge.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if (!$context instanceof \context_user) {
            return;
        }
        self::delete_for_user((int) $context->instanceid);
    }

    /**
     * Delete all data for a user in their approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && (int) $context->instanceid === $userid) {
                self::delete_for_user($userid);
            }
        }
    }

    /**
     * Delete data for the approved users within a context.
     *
     * @param approved_userlist $userlist The approved users.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_user) {
            return;
        }
        if (in_array((int) $context->instanceid, array_map('intval', $userlist->get_userids()), true)) {
            self::delete_for_user((int) $context->instanceid);
        }
    }

    /**
     * Remove every row this plugin holds for one user.
     *
     * @param int $userid The user id.
     * @return void
     */
    protected static function delete_for_user(int $userid): void {
        global $DB;
        $DB->delete_records('block_excellencepoints_totals', ['userid' => $userid]);
        $DB->delete_records('block_excellencepoints_log', ['userid' => $userid]);
    }
}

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
 * Upgrade steps for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade the block_excellencepoints database schema.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool
 */
function xmldb_block_excellencepoints_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026071501) {
        // Ensure both plugin tables exist with the expected schema. This
        // repairs sites where an earlier registration of the component meant
        // db/install.xml was never executed (Moodle only runs install.xml on
        // a first-time install, not on upgrades). Dropping a wrong-schema
        // table is safe here: all plugin data is rebuilt from the activity
        // source tables by the reconciliation scheduled task.

        // Totals table: one aggregated row per user.
        $table = new xmldb_table('block_excellencepoints_totals');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('assignment_points', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('project_points', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('quiz_points', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('attendance_points', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('total_points', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN_UNIQUE, ['userid'], 'user', ['id']);

        $requiredfields = ['userid', 'assignment_points', 'project_points', 'quiz_points',
            'attendance_points', 'total_points', 'timemodified'];
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        } else {
            foreach ($requiredfields as $fieldname) {
                if (!$dbman->field_exists($table, $fieldname)) {
                    $dbman->drop_table($table);
                    $dbman->create_table($table);
                    break;
                }
            }
        }

        // Log table: raw audit trail, one row per awarded action.
        $table = new xmldb_table('block_excellencepoints_log');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('criterion', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('points', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sourcetable', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sourceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('criterionsource', XMLDB_INDEX_UNIQUE, ['criterion', 'sourceid', 'sourcetable']);
        $table->add_index('usercritcm', XMLDB_INDEX_NOTUNIQUE, ['userid', 'criterion', 'cmid']);

        $requiredfields = ['userid', 'courseid', 'cmid', 'criterion', 'points',
            'sourcetable', 'sourceid', 'timecreated'];
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        } else {
            foreach ($requiredfields as $fieldname) {
                if (!$dbman->field_exists($table, $fieldname)) {
                    $dbman->drop_table($table);
                    $dbman->create_table($table);
                    break;
                }
            }
        }

        upgrade_block_savepoint(true, 2026071501, 'excellencepoints');
    }

    return true;
}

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
 * Event observer registrations for block_excellencepoints.
 *
 * Observers are registered as non-internal so they run after the triggering
 * transaction commits. This keeps the duplicate-key idempotency guard safe on
 * PostgreSQL (a caught duplicate insert must not abort a caller transaction)
 * and means awards are never based on rolled-back data.
 *
 * The mod_attendance observer is safe to register even when mod_attendance is
 * not installed: the event simply never fires.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\mod_assign\event\assessable_submitted',
        'callback' => '\block_excellencepoints\observer::assessable_submitted',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_quiz\event\attempt_submitted',
        'callback' => '\block_excellencepoints\observer::quiz_attempt_submitted',
        'internal' => false,
    ],
    [
        'eventname' => '\mod_attendance\event\attendance_taken',
        'callback' => '\block_excellencepoints\observer::attendance_taken',
        'internal' => false,
    ],
];

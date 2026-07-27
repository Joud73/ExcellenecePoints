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
 * English strings for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['assignmentheading'] = 'Assignment submissions';
$string['assignmentheading_desc'] = 'Points awarded when a student submits an assignment. Each student earns the award at most once per assignment, regardless of resubmissions.';
$string['assignmentpoints'] = 'Points per assignment submission';
$string['assignmentpoints_desc'] = 'Excellence points awarded the first time a student submits each assignment.';
$string['attendanceheading'] = 'Attendance';
$string['attendanceheading_desc'] = 'Points awarded per attendance record, according to the status a teacher marks (present, late, and so on). Requires the third-party Attendance activity (mod_attendance).';
$string['attendancemapping'] = 'Attendance status points mapping';
$string['attendancemapping_desc'] = 'One line per attendance status, in the form <code>ACRONYM=points</code> (for example <code>P=2</code>). Acronyms are matched case-insensitively and site-wide: the same acronym in any course maps to the same points. Statuses with 0 points earn nothing. Status acronyms currently found on this site: {$a}';
$string['attendancenotinstalled'] = 'The Attendance activity module (mod_attendance) is not installed on this site. The attendance criterion is disabled and will not appear in the block; all other criteria keep working normally. Install mod_attendance and revisit this page to configure attendance points.';
$string['criterion_assignment'] = 'Assignments';
$string['criterion_attendance'] = 'Attendance';
$string['criterion_project'] = 'Projects';
$string['criterion_quiz'] = 'Quizzes';
$string['enable_assignment'] = 'Enable assignment points';
$string['enable_assignment_desc'] = 'Award excellence points for assignment submissions.';
$string['enable_attendance'] = 'Enable attendance points';
$string['enable_attendance_desc'] = 'Award excellence points for attendance records, according to the status mapping below.';
$string['enable_project'] = 'Enable project points';
$string['enable_project_desc'] = 'Award excellence points for project submissions (assignments whose ID number starts with the configured prefix).';
$string['enable_quiz'] = 'Enable quiz points';
$string['enable_quiz_desc'] = 'Award excellence points for finished quiz attempts.';
$string['excellencepoints:addinstance'] = 'Add a new Excellence Points block';
$string['excellencepoints:myaddinstance'] = 'Add a new Excellence Points block to Dashboard';
$string['nocriteria'] = 'No excellence points criteria are currently enabled.';
$string['nostatusesfound'] = 'none yet — the defaults below cover the standard Present/Late/Excused/Absent set';
$string['onlystudents'] = 'Excellence points are only shown to students. Log in as a student to see the content.';
$string['pluginname'] = 'Excellence Points';
$string['privacy:export:log'] = 'Awards log';
$string['privacy:metadata:log'] = 'Audit trail of every excellence points award.';
$string['privacy:metadata:log:cmid'] = 'The course module the award relates to.';
$string['privacy:metadata:log:courseid'] = 'The course the awarded action happened in.';
$string['privacy:metadata:log:criterion'] = 'The criterion the points were awarded for (assignment, project, quiz or attendance).';
$string['privacy:metadata:log:points'] = 'The number of points awarded.';
$string['privacy:metadata:log:sourceid'] = 'The ID of the source record (submission, quiz attempt or attendance log entry).';
$string['privacy:metadata:log:sourcetable'] = 'The activity table the award was derived from.';
$string['privacy:metadata:log:timecreated'] = 'When the points were awarded.';
$string['privacy:metadata:log:userid'] = 'The user who was awarded the points.';
$string['privacy:metadata:totals'] = 'Aggregated excellence points per user.';
$string['privacy:metadata:totals:assignmentpoints'] = 'Total points earned from assignment submissions.';
$string['privacy:metadata:totals:attendancepoints'] = 'Total points earned from attendance.';
$string['privacy:metadata:totals:projectpoints'] = 'Total points earned from project submissions.';
$string['privacy:metadata:totals:quizpoints'] = 'Total points earned from quiz completions.';
$string['privacy:metadata:totals:timemodified'] = 'When the totals were last updated.';
$string['privacy:metadata:totals:totalpoints'] = 'The user\'s overall excellence points total.';
$string['privacy:metadata:totals:userid'] = 'The user the totals belong to.';
$string['projectheading'] = 'Project submissions';
$string['projectheading_desc'] = 'Moodle has no separate "project" activity type: projects are ordinary assignments identified by a naming convention. An assignment counts as a project when its <strong>ID number</strong> (Common module settings, in the assignment settings) starts with the prefix configured below. Make sure teachers know to set the ID number when they create project assignments — without it the submission is counted as a regular assignment.';
$string['projectpoints'] = 'Points per project submission';
$string['projectpoints_desc'] = 'Excellence points awarded the first time a student submits each project.';
$string['projectprefix'] = 'Project ID number prefix';
$string['projectprefix_desc'] = 'Assignments whose course-module ID number starts with this prefix are counted as projects. Matched case-insensitively. Leave empty to disable project detection entirely.';
$string['quizcompletionmode'] = 'Quiz completion mode';
$string['quizcompletionmode_desc'] = '"First finished attempt" awards points only once per quiz per student, so repeated attempts cannot be used to farm points. "Any finished attempt" awards points for every finished attempt.';
$string['quizheading'] = 'Quiz completions';
$string['quizheading_desc'] = 'Points awarded when a student finishes a quiz attempt. Teacher previews never earn points.';
$string['quizmode_anyattempt'] = 'Any finished attempt';
$string['quizmode_firstattempt'] = 'First finished attempt per quiz only';
$string['quizpoints'] = 'Points per quiz completion';
$string['quizpoints_desc'] = 'Excellence points awarded per qualifying finished quiz attempt.';
$string['reconciliationheading'] = 'Reconciliation';
$string['reconciliationheading_desc'] = 'A scheduled task reconciles the stored points against the activity tables nightly (02:30 by default), correcting drift from missed events, course restores, bulk imports, deleted submissions or edited attendance statuses. Adjust the schedule under Site administration &gt; Server &gt; Scheduled tasks &gt; "Excellence points reconciliation".';
$string['reconciliationtask'] = 'Excellence points reconciliation';
$string['totalpoints'] = 'Total points';

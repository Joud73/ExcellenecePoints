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
 * Arabic strings for block_excellencepoints.
 *
 * @package    block_excellencepoints
 * @copyright  2026 Jouda Aldhuwaihi <joudaldhuwaihi@aol.edu.sa>
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['assignmentheading'] = 'تسليم الواجبات';
$string['assignmentheading_desc'] = 'تُمنح النقاط عندما يسلّم الطالب واجبًا. يحصل الطالب على النقاط مرة واحدة فقط لكل واجب، بغض النظر عن إعادة التسليم.';
$string['assignmentpoints'] = 'النقاط لكل تسليم واجب';
$string['assignmentpoints_desc'] = 'نقاط التميز الممنوحة عند أول تسليم للطالب لكل واجب.';
$string['attendanceheading'] = 'الحضور';
$string['attendanceheading_desc'] = 'تُمنح النقاط لكل سجل حضور وفقًا للحالة التي يرصدها المعلم (حاضر، متأخر، وهكذا). يتطلب وحدة نشاط الحضور الخارجية (mod_attendance).';
$string['attendancemapping'] = 'ربط حالات الحضور بالنقاط';
$string['attendancemapping_desc'] = 'سطر واحد لكل حالة حضور بالصيغة <code>ACRONYM=points</code> (مثال: <code>P=2</code>). تتم مطابقة الاختصارات دون تمييز بين الأحرف الكبيرة والصغيرة وعلى مستوى الموقع بأكمله: الاختصار نفسه في أي مقرر يقابل النقاط نفسها. الحالات ذات 0 نقطة لا تمنح شيئًا. اختصارات الحالات الموجودة حاليًا في هذا الموقع: {$a}';
$string['attendancenotinstalled'] = 'وحدة نشاط الحضور (mod_attendance) غير مثبّتة في هذا الموقع. معيار الحضور معطّل ولن يظهر في الكتلة؛ بينما تستمر بقية المعايير في العمل بشكل طبيعي. ثبّت mod_attendance ثم عُد إلى هذه الصفحة لضبط نقاط الحضور.';
$string['criterion_assignment'] = 'الواجبات';
$string['criterion_attendance'] = 'الحضور';
$string['criterion_project'] = 'المشاريع';
$string['criterion_quiz'] = 'الاختبارات';
$string['enable_assignment'] = 'تفعيل نقاط الواجبات';
$string['enable_assignment_desc'] = 'منح نقاط تميز مقابل تسليم الواجبات.';
$string['enable_attendance'] = 'تفعيل نقاط الحضور';
$string['enable_attendance_desc'] = 'منح نقاط تميز مقابل سجلات الحضور وفقًا لجدول الربط أدناه.';
$string['enable_project'] = 'تفعيل نقاط المشاريع';
$string['enable_project_desc'] = 'منح نقاط تميز مقابل تسليم المشاريع (الواجبات التي يبدأ رقمها التعريفي بالبادئة المحددة).';
$string['enable_quiz'] = 'تفعيل نقاط الاختبارات';
$string['enable_quiz_desc'] = 'منح نقاط تميز مقابل محاولات الاختبار المكتملة.';
$string['excellencepoints:addinstance'] = 'إضافة كتلة نقاط التميز جديدة';
$string['excellencepoints:myaddinstance'] = 'إضافة كتلة نقاط التميز إلى لوحة التحكم';
$string['nocriteria'] = 'لا توجد معايير مفعّلة حاليًا لنقاط التميز.';
$string['nostatusesfound'] = 'لا توجد حالات بعد — القيم الافتراضية أدناه تغطي المجموعة القياسية: حاضر/متأخر/معذور/غائب';
$string['onlystudents'] = 'تُعرض نقاط التميز للطلاب فقط. سجّل الدخول بحساب طالب لرؤية المحتوى.';
$string['pluginname'] = 'نقاط التميز';
$string['privacy:export:log'] = 'سجل النقاط الممنوحة';
$string['privacy:metadata:log'] = 'سجل تدقيق لكل عملية منح نقاط تميز.';
$string['privacy:metadata:log:cmid'] = 'وحدة المقرر التي يتعلق بها المنح.';
$string['privacy:metadata:log:courseid'] = 'المقرر الذي حدث فيه الإجراء الممنوح عليه النقاط.';
$string['privacy:metadata:log:criterion'] = 'المعيار الذي مُنحت النقاط بموجبه (واجب، مشروع، اختبار أو حضور).';
$string['privacy:metadata:log:points'] = 'عدد النقاط الممنوحة.';
$string['privacy:metadata:log:sourceid'] = 'معرّف السجل المصدر (تسليم، محاولة اختبار أو سجل حضور).';
$string['privacy:metadata:log:sourcetable'] = 'جدول النشاط الذي اشتُق منه المنح.';
$string['privacy:metadata:log:timecreated'] = 'وقت منح النقاط.';
$string['privacy:metadata:log:userid'] = 'المستخدم الذي مُنح النقاط.';
$string['privacy:metadata:totals'] = 'إجمالي نقاط التميز لكل مستخدم.';
$string['privacy:metadata:totals:assignmentpoints'] = 'إجمالي النقاط المكتسبة من تسليم الواجبات.';
$string['privacy:metadata:totals:attendancepoints'] = 'إجمالي النقاط المكتسبة من الحضور.';
$string['privacy:metadata:totals:projectpoints'] = 'إجمالي النقاط المكتسبة من تسليم المشاريع.';
$string['privacy:metadata:totals:quizpoints'] = 'إجمالي النقاط المكتسبة من إكمال الاختبارات.';
$string['privacy:metadata:totals:timemodified'] = 'وقت آخر تحديث للإجماليات.';
$string['privacy:metadata:totals:totalpoints'] = 'إجمالي نقاط التميز الكلي للمستخدم.';
$string['privacy:metadata:totals:userid'] = 'المستخدم الذي تعود إليه الإجماليات.';
$string['projectheading'] = 'تسليم المشاريع';
$string['projectheading_desc'] = 'لا يوجد في Moodle نوع نشاط مستقل باسم "مشروع": المشاريع هي واجبات عادية تُحدَّد باتفاقية تسمية. يُحتسب الواجب مشروعًا عندما يبدأ <strong>الرقم التعريفي</strong> الخاص به (إعدادات الوحدة العامة في إعدادات الواجب) بالبادئة المحددة أدناه. تأكد من معرفة المعلمين بضرورة تعيين الرقم التعريفي عند إنشاء واجبات المشاريع — بدونه سيُحتسب التسليم واجبًا عاديًا.';
$string['projectpoints'] = 'النقاط لكل تسليم مشروع';
$string['projectpoints_desc'] = 'نقاط التميز الممنوحة عند أول تسليم للطالب لكل مشروع.';
$string['projectprefix'] = 'بادئة الرقم التعريفي للمشاريع';
$string['projectprefix_desc'] = 'تُحتسب الواجبات التي يبدأ رقمها التعريفي بهذه البادئة مشاريعَ. تتم المطابقة دون تمييز بين الأحرف الكبيرة والصغيرة. اترك الحقل فارغًا لتعطيل اكتشاف المشاريع نهائيًا.';
$string['quizcompletionmode'] = 'وضع احتساب إكمال الاختبار';
$string['quizcompletionmode_desc'] = '"أول محاولة مكتملة" يمنح النقاط مرة واحدة فقط لكل اختبار لكل طالب، بحيث لا يمكن تكرار المحاولات لجمع النقاط. "أي محاولة مكتملة" يمنح النقاط عن كل محاولة مكتملة.';
$string['quizheading'] = 'إكمال الاختبارات';
$string['quizheading_desc'] = 'تُمنح النقاط عندما يُنهي الطالب محاولة اختبار. معاينات المعلم لا تمنح نقاطًا أبدًا.';
$string['quizmode_anyattempt'] = 'أي محاولة مكتملة';
$string['quizmode_firstattempt'] = 'أول محاولة مكتملة لكل اختبار فقط';
$string['quizpoints'] = 'النقاط لكل إكمال اختبار';
$string['quizpoints_desc'] = 'نقاط التميز الممنوحة عن كل محاولة اختبار مكتملة مؤهلة.';
$string['reconciliationheading'] = 'المطابقة الدورية';
$string['reconciliationheading_desc'] = 'تقوم مهمة مجدولة بمطابقة النقاط المخزنة مع جداول الأنشطة ليليًا (02:30 افتراضيًا)، لتصحيح أي انحراف ناتج عن أحداث فائتة أو استعادة مقررات أو استيراد جماعي أو حذف تسليمات أو تعديل حالات الحضور. يمكن ضبط الجدولة من: إدارة الموقع &gt; الخادم &gt; المهام المجدولة &gt; "مطابقة نقاط التميز".';
$string['reconciliationtask'] = 'مطابقة نقاط التميز';
$string['totalpoints'] = 'مجموع النقاط';

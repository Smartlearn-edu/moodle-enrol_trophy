<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Trophy enrolment plugin course enrolment index page (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_trophy\local\currency_registry;
use enrol_trophy\local\enrol_evaluator;
use enrol_trophy\local\ledger_manager;
use enrol_trophy\output\enrol_gate;

$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
$context = context_course::instance($course->id, MUST_EXIST);

require_login();
if (isguestuser()) {
    throw new moodle_exception('noguestaccess', 'core');
}

$PAGE->set_course($course);
$PAGE->set_pagelayout('course');
$PAGE->set_url('/enrol/trophy/index.php', ['id' => $course->id]);
$PAGE->set_title(get_string('pluginname', 'enrol_trophy'));
$PAGE->set_heading($course->fullname);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'enrol_trophy'));

$instances = $DB->get_records('enrol', ['courseid' => $course->id, 'enrol' => 'trophy', 'status' => ENROL_INSTANCE_ENABLED]);

if (empty($instances)) {
    echo $OUTPUT->notification(get_string('nocreditinstance', 'enrol_trophy', $course->fullname), 'notifyproblem');
    echo $OUTPUT->continue_button(new moodle_url('/course/view.php', ['id' => $course->id]));
    echo $OUTPUT->footer();
    exit;
}

$categoryname = currency_registry::get_scope_display_name(0);
$balancesbycurrency = ledger_manager::get_all_available_balances((int)$USER->id, 0, true);
$userpoints = (int)($balancesbycurrency['points'] ?? 0);

$ptsobj = (object)[
    'category' => $categoryname,
    'points'   => (string)$userpoints,
];
echo html_writer::tag('div', get_string('availablepoints_category', 'enrol_trophy', $ptsobj), ['class' => 'alert alert-info mb-3']);

if (is_enrolled($context, $USER, '', true)) {
    echo $OUTPUT->notification(get_string('youenrolledincourse', 'enrol'), 'notifysuccess');
    echo $OUTPUT->continue_button(new moodle_url('/course/view.php', ['id' => $course->id]));
    echo $OUTPUT->footer();
    exit;
}

// Pre-fetch instance cost configs and enrolment counts in bulk (zero N+1 queries).
$instanceids = array_map('intval', array_keys($instances));
[$insql, $inparams] = $DB->get_in_or_equal($instanceids, SQL_PARAMS_NAMED, 'inst');
$costrecsraw = $DB->get_records_select('enrol_trophy', "instance $insql", $inparams);
$costrecs = [];
foreach ($costrecsraw as $rec) {
    $costrecs[(int)$rec->instance] = $rec;
}

$enrolcounts = $DB->get_records_sql_menu(
    "SELECT enrolid, COUNT('x') AS cnt
       FROM {user_enrolments}
      WHERE enrolid $insql
   GROUP BY enrolid",
    $inparams
);

$renderer = $PAGE->get_renderer('enrol_trophy');
$now = time();

echo html_writer::start_tag('div', ['class' => 'enrol_trophy_instances']);

foreach ($instances as $instance) {
    $blockedmsg = '';
    if (!$instance->customint6) {
        $blockedmsg = get_string('cantenrol', 'enrol_trophy');
    } else if ($instance->enrolstartdate && $instance->enrolstartdate > $now) {
        $blockedmsg = get_string('canntenrolearly', 'enrol_trophy', userdate($instance->enrolstartdate));
    } else if ($instance->enrolenddate && $instance->enrolenddate < $now) {
        $blockedmsg = get_string('canntenrollate', 'enrol_trophy', userdate($instance->enrolenddate));
    } else if ($instance->customint3 > 0) {
        $count = (int)($enrolcounts[$instance->id] ?? 0);
        if ($count >= (int)$instance->customint3) {
            $blockedmsg = get_string('maxenrolledreached', 'enrol_trophy');
        }
    }

    $eval = enrol_evaluator::evaluate(
        $instance,
        $course,
        (int)$USER->id,
        $costrecs[(int)$instance->id] ?? null,
        $balancesbycurrency
    );

    if ($instance->customint5 && $blockedmsg === '') {
        require_once($CFG->dirroot . '/enrol/trophy/enrol_form.php');
        echo html_writer::start_tag('div', ['class' => 'enrol_instance card mb-3 p-3 shadow-sm rounded-3']);
        $instancename = format_string($instance->name ?: get_string('pluginname', 'enrol_trophy'));
        echo html_writer::tag('h3', $instancename, ['class' => 'h5 fw-bold mb-2']);
        if (!empty($instance->enrolperiod)) {
            echo html_writer::tag(
                'p',
                get_string('enrolperiod', 'enrol_trophy') . ': ' . format_time($instance->enrolperiod),
                ['class' => 'small text-muted mb-2']
            );
        }
        $form = new enrol_trophy_enrol_form(
            new moodle_url('/enrol/trophy/enrol.php'),
            ['instance' => $instance, 'eval' => $eval]
        );
        $form->display();
        echo html_writer::end_tag('div');
    } else {
        echo $renderer->render_enrol_gate(new enrol_gate($eval, $blockedmsg, true, false));
    }
}

echo html_writer::end_tag('div');

$PAGE->requires->js_call_amd('enrol_trophy/trophy', 'init');

echo $OUTPUT->footer();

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
 * Trophy enrolment processor.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

$enrolid = required_param('id', PARAM_INT);
$enrolstart = optional_param('enrolstart', 0, PARAM_INT);

$instance = $DB->get_record('enrol', ['id' => $enrolid, 'enrol' => 'trophy'], '*', MUST_EXIST);
$course = $DB->get_record('course', ['id' => $instance->courseid], '*', MUST_EXIST);
$context = context_course::instance($course->id, MUST_EXIST);

// Security checks.
require_login();
if (isguestuser()) {
    throw new moodle_exception('noguestaccess', 'core');
}
if (!is_enrolled($context, null, '', true)) {
    require_capability('enrol/trophy:enrolself', $context);
}

// Page setup.
$PAGE->set_url('/enrol/trophy/enrol.php', ['id' => $instance->id]);
$PAGE->set_course($course);
$PAGE->set_context($context);
$PAGE->set_pagelayout('course');
$PAGE->set_title(get_string('pluginname', 'enrol_trophy'));
$PAGE->set_heading($course->fullname);

$alreadyenrolled = is_enrolled($context, null, '', true);
$form = null;
$formerror = '';

if (!$alreadyenrolled) {
    if ($enrolstart && confirm_sesskey()) {
        // Direct trophy enrollment without password.
        $plugin = enrol_get_plugin('trophy');
        $result = $plugin->enrol_self($instance);
        if ($result['status']) {
            redirect(
                new moodle_url('/course/view.php', ['id' => $course->id]),
                $result['message'],
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        } else {
            redirect(
                new moodle_url('/enrol/trophy/index.php', ['id' => $course->id]),
                $result['error'],
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }
    }

    // Process the enrollment form before outputting the page header so redirects work cleanly.
    require_once($CFG->dirroot . '/enrol/trophy/enrol_form.php');
    $form = new enrol_trophy_enrol_form(null, $instance);

    if ($data = $form->get_data()) {
        $plugin = enrol_get_plugin('trophy');
        $result = $plugin->enrol_self($instance, $data);

        if ($result['status']) {
            redirect(
                new moodle_url('/course/view.php', ['id' => $course->id]),
                $result['message'],
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        } else {
            $formerror = $result['error'];
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'enrol_trophy'));

if ($alreadyenrolled) {
    // Already enrolled.
    echo $OUTPUT->notification(get_string('youenrolledincourse', 'enrol'), 'info');
    echo $OUTPUT->continue_button(new moodle_url('/course/view.php', ['id' => $course->id]));
} else {
    if ($formerror !== '') {
        echo $OUTPUT->notification($formerror, 'error');
    }
    $form->display();
}

echo $OUTPUT->footer();

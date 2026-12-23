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
 * Adds new instance of enrol_trophy to specified course or edits current instance (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

require_once('edit_form.php');
require_once('locallib.php');

$courseid   = required_param('courseid', PARAM_INT);
$instanceid = optional_param('id', 0, PARAM_INT);

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($course->id, MUST_EXIST);

require_login($course);
require_capability('enrol/trophy:config', $context);

$PAGE->set_url('/enrol/trophy/edit.php', ['courseid' => $course->id, 'id' => $instanceid]);
$PAGE->set_pagelayout('admin');

$return = new moodle_url('/enrol/instances.php', ['id' => $course->id]);
if (!enrol_is_enabled('trophy')) {
    redirect($return);
}

$plugin = enrol_get_plugin('trophy');

if ($instanceid) {
    $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'trophy', 'id' => $instanceid], '*', MUST_EXIST);
    $creditdata = $DB->get_record('enrol_trophy', ['instance' => $instance->id]);
    $instance->costmode = $creditdata ? enrol_trophy_normalize_costmode($creditdata->costmode) : 'points_only';
    $instance->creditrequired = $creditdata ? (int)$creditdata->creditrequired : 10;
    $instance->medalrequired = $creditdata ? (int)$creditdata->medalrequired : 1;
    $instance->consumptionmode = $creditdata
        ? enrol_trophy_normalize_consumptionmode($creditdata->consumptionmode ?? null)
        : 'spend';
} else {
    require_capability('moodle/course:enrolconfig', $context);
    navigation_node::override_active_url(new moodle_url('/enrol/instances.php', ['id' => $course->id]));
    $instance = new stdClass();
    $instance->id = null;
    $instance->courseid = $course->id;
    $instance->costmode = 'points_only';
    $instance->creditrequired = 10;
    $instance->medalrequired = 1;
    $instance->consumptionmode = $plugin->get_config('default_consumptionmode') ?: 'auto';
}

$mform = new enrol_trophy_edit_form(null, [$instance, $plugin, $context]);

if ($mform->is_cancelled()) {
    redirect($return);
} else if ($data = $mform->get_data()) {
    $costmode = enrol_trophy_normalize_costmode($data->costmode ?? 'points_only');
    $creditrequired = max(0, (int)($data->creditrequired ?? 0));
    $medalrequired = max(0, (int)($data->medalrequired ?? 0));
    $consumptionmode = enrol_trophy_normalize_consumptionmode($data->consumptionmode ?? 'auto');
    $notifyall = ((int)($data->expirynotify ?? 0) === 2) ? 1 : 0;

    if ($instance->id) {
        $instance->status          = $data->status;
        $instance->name            = $data->name;
        $instance->roleid          = $data->roleid;
        $instance->enrolperiod     = $data->enrolperiod;
        $instance->enrolstartdate  = $data->enrolstartdate;
        $instance->enrolenddate    = $data->enrolenddate;
        $instance->expirynotify    = $data->expirynotify;
        $instance->notifyall       = $notifyall;
        $instance->expirythreshold = $data->expirythreshold;
        $instance->customint3      = $data->customint3;
        $instance->customint4      = $data->customint4;
        $instance->customint5      = $data->customint5;
        $instance->customint6      = $data->customint6;
        $instance->customchar1     = $data->customchar1 ?? '';
        $instance->timemodified    = time();

        $DB->update_record('enrol', $instance);

        if ($creditrecord = $DB->get_record('enrol_trophy', ['instance' => $instance->id])) {
            $creditrecord->costmode        = $costmode;
            $creditrecord->creditrequired  = $creditrequired;
            $creditrecord->medalrequired   = $medalrequired;
            $creditrecord->medaltype       = 'trophy';
            $creditrecord->consumptionmode = $consumptionmode;
            $creditrecord->creditreward    = 0;
            $DB->update_record('enrol_trophy', $creditrecord);
        } else {
            $creditrecord = new stdClass();
            $creditrecord->instance        = $instance->id;
            $creditrecord->costmode        = $costmode;
            $creditrecord->creditrequired  = $creditrequired;
            $creditrecord->medalrequired   = $medalrequired;
            $creditrecord->medaltype       = 'trophy';
            $creditrecord->consumptionmode = $consumptionmode;
            $creditrecord->creditreward    = 0;
            $DB->insert_record('enrol_trophy', $creditrecord);
        }
    } else {
        $fields = [
            'status'          => $data->status,
            'name'            => $data->name,
            'roleid'          => $data->roleid,
            'enrolperiod'     => $data->enrolperiod,
            'enrolstartdate'  => $data->enrolstartdate,
            'enrolenddate'    => $data->enrolenddate,
            'expirynotify'    => $data->expirynotify,
            'notifyall'       => $notifyall,
            'expirythreshold' => $data->expirythreshold,
            'customint3'      => $data->customint3,
            'customint4'      => $data->customint4,
            'customint5'      => $data->customint5,
            'customint6'      => $data->customint6,
            'customchar1'     => $data->customchar1 ?? '',
            'costmode'        => $costmode,
            'creditrequired'  => $creditrequired,
            'medalrequired'   => $medalrequired,
            'medaltype'       => 'trophy',
            'consumptionmode' => $consumptionmode,
        ];

        $plugin->add_instance($course, $fields);
    }

    redirect($return);
}

$PAGE->set_heading($course->fullname);
$PAGE->set_title(get_string('pluginname', 'enrol_trophy'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'enrol_trophy'));
$mform->display();
echo $OUTPUT->footer();

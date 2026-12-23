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
 * Admin Global Points & Trophy Balance Management page (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/user/lib.php');

use enrol_trophy\local\ledger_manager;
use enrol_trophy\output\manage_users;

$action = optional_param('action', '', PARAM_ALPHA);
$search = optional_param('search', '', PARAM_RAW);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 30;

admin_externalpage_setup('enroltrophymanage');
require_capability('moodle/user:update', context_system::instance());

$urlparams = [];
if ($search !== '') {
    $urlparams['search'] = $search;
}

$PAGE->set_url('/enrol/trophy/manage.php', $urlparams);
$PAGE->set_title(get_string('creditmanagement', 'enrol_trophy'));
$PAGE->set_heading(get_string('creditmanagement', 'enrol_trophy'));

// Handle single-course retroactive completion sync.
if ($action === 'synccompletions' && confirm_sesskey()) {
    $synccourseid = optional_param('synccourseid', 0, PARAM_INT);
    if ($synccourseid > 0) {
        $res = ledger_manager::sync_course_past_completions($synccourseid);
        $message = get_string('synccompletions_result_free', 'enrol_trophy', (object)$res);
        redirect(new moodle_url('/enrol/trophy/manage.php', $urlparams), $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
    redirect(new moodle_url('/enrol/trophy/manage.php', $urlparams));
}

// Handle bulk Global balance updates with audit reason (zero N+1).
if ($action === 'update' && confirm_sesskey()) {
    $userids = optional_param_array('userids', [], PARAM_INT);
    $amount = max(0, (int)round(required_param('credits', PARAM_FLOAT)));
    $rawcurrency = optional_param('currencytype', 'points', PARAM_ALPHANUMEXT);
    $currencytype = ($rawcurrency === 'trophy') ? 'trophy' : 'points';
    $operation = required_param('operation', PARAM_ALPHA);
    $reason = trim(optional_param('reason', '', PARAM_TEXT));

    if (!empty($userids) && ($operation === 'add' || $operation === 'subtract' || $operation === 'set')) {
        $isdelta = ($operation !== 'set');
        $val = ($operation === 'subtract') ? -$amount : $amount;

        ledger_manager::bulk_adjust_balances(
            $userids,
            0,
            $currencytype,
            (float)$val,
            $isdelta,
            ledger_manager::ACTION_ADMIN_ADJUST,
            (int)$USER->id,
            $reason !== '' ? $reason : null
        );

        $message = get_string('creditsupdated', 'enrol_trophy');
        redirect(new moodle_url('/enrol/trophy/manage.php', $urlparams), $message, null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$PAGE->requires->js_call_amd('enrol_trophy/trophy', 'initManage');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('creditmanagement', 'enrol_trophy'));

$renderer = $PAGE->get_renderer('enrol_trophy');
echo $renderer->render_manage_users(new manage_users($search, $page, $perpage));

echo $OUTPUT->footer();

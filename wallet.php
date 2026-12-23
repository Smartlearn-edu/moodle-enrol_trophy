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
 * Student rewards, Global Wallet, and personal transaction ledger dashboard (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_trophy\local\ledger_manager;
use enrol_trophy\output\wallet_dashboard;

$userid = optional_param('userid', 0, PARAM_INT);
$tab = optional_param('tab', 'wallet', PARAM_ALPHA);
if ($tab === 'rewards') {
    $tab = 'wallet';
}
$allowedtabs = ['wallet', 'ready', 'almost', 'ledger'];
if (!in_array($tab, $allowedtabs, true)) {
    $tab = 'wallet';
}
$lpage = optional_param('lpage', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

require_login();
if (isguestuser()) {
    throw new moodle_exception('noguestaccess', 'core');
}

if ($userid && $userid != $USER->id) {
    $targetuser = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
    $usercontext = context_user::instance($targetuser->id);
    require_capability('moodle/user:viewdetails', $usercontext);
} else {
    $targetuser = $USER;
    $usercontext = context_user::instance($USER->id);
}

$urlparams = ['userid' => $targetuser->id];
if ($tab !== 'wallet') {
    $urlparams['tab'] = $tab;
}
if ($lpage > 0) {
    $urlparams['lpage'] = $lpage;
}

$PAGE->set_url('/enrol/trophy/wallet.php', $urlparams);
$PAGE->set_context($usercontext);
$PAGE->set_pagelayout('standard');

$title = ($targetuser->id == $USER->id)
    ? get_string('mywallet', 'enrol_trophy')
    : fullname($targetuser) . ': ' . get_string('mywallet', 'enrol_trophy');

$PAGE->set_title($title);
$PAGE->set_heading($title);

$PAGE->navbar->add(fullname($targetuser), new moodle_url('/user/profile.php', ['id' => $targetuser->id]));
$PAGE->navbar->add(get_string('mywallet', 'enrol_trophy'));

$cansync = ((int)$targetuser->id === (int)$USER->id || has_capability('moodle/user:update', context_system::instance()));

if ($action === 'sync' && $cansync && confirm_sesskey()) {
    $syncres = ledger_manager::sync_user_past_completions((int)$targetuser->id);
    $redirecturl = new moodle_url('/enrol/trophy/wallet.php', $urlparams);
    if (!empty($syncres['rewardscount']) && $syncres['rewardscount'] > 0) {
        redirect(
            $redirecturl,
            get_string('pastcompletionssynced', 'enrol_trophy', (object)$syncres),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } else {
        redirect(
            $redirecturl,
            get_string('nopastcompletions', 'enrol_trophy'),
            null,
            \core\output\notification::NOTIFY_INFO
        );
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);

$renderer = $PAGE->get_renderer('enrol_trophy');
echo $renderer->render_wallet_dashboard(new wallet_dashboard($targetuser, $cansync, $tab, $lpage));

echo $OUTPUT->footer();

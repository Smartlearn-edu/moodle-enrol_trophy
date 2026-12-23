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
 * Course Trophy Leaderboard page (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_trophy\local\rank_manager;
use enrol_trophy\output\ranks_page;

$scope = optional_param('scope', 'course', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

require_login();
if (isguestuser()) {
    throw new moodle_exception('noguestaccess', 'core');
}

if ($id <= 0) {
    redirect(new moodle_url('/enrol/trophy/wallet.php'));
}

$course = get_course($id);
require_login($course);

$PAGE->set_url('/enrol/trophy/ranks.php', ['scope' => 'course', 'id' => $course->id]);
$PAGE->set_context(context_course::instance($course->id));
$PAGE->set_pagelayout('incourse');

$title = get_string('course_ranks', 'enrol_trophy');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);

if (!rank_manager::is_leaderboard_enabled()) {
    echo $OUTPUT->notification(get_string('leaderboard_disabled_notice', 'enrol_trophy'), 'info');
} else {
    $renderer = $PAGE->get_renderer('enrol_trophy');
    echo $renderer->render_ranks_page(new ranks_page((int)$course->id, (int)$USER->id));
}

echo $OUTPUT->footer();

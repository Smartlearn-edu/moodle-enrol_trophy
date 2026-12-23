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
 * Admin-only Trophy Pro showcase page (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use enrol_trophy\output\pro_page;

admin_externalpage_setup('enrol_trophy_pro');

$PAGE->set_url('/enrol/trophy/pro.php');
$title = get_string('pro_page_title', 'enrol_trophy');
$PAGE->set_title($title);
$PAGE->set_heading($title);

echo $OUTPUT->header();
$renderer = $PAGE->get_renderer('enrol_trophy');
echo $renderer->render_pro_page(new pro_page());
echo $OUTPUT->footer();

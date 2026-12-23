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
 * Trophy enrollment plugin uninstallation script.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Custom code to be run on uninstalling the plugin.
 *
 * @return bool
 */
function xmldb_enrol_trophy_uninstall(): bool {
    global $DB;

    $trophyfieldname = get_config('enrol_trophy', 'trophyfieldname');
    if (empty($trophyfieldname)) {
        $trophyfieldname = 'my_trophy';
    }

    $fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => $trophyfieldname]);
    if ($fieldid) {
        $DB->delete_records('user_info_data', ['fieldid' => (int)$fieldid]);
        $DB->delete_records('user_info_field', ['id' => (int)$fieldid]);
    }

    return true;
}

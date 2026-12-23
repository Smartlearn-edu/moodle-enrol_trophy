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
 * Trophy enrollment plugin installation script.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Custom code to be run on installing the plugin.
 *
 * @return bool
 */
function xmldb_enrol_trophy_install(): bool {
    global $CFG, $DB;

    // Check if the profile field for credits/trophies exists, and create it if it doesn't.
    require_once($CFG->dirroot . '/enrol/trophy/locallib.php');

    $plugin = enrol_get_plugin('trophy');
    $trophyfieldname = $plugin->get_config('trophyfieldname');

    if (!$trophyfieldname) {
        // Use default value if not set.
        $trophyfieldname = 'my_trophy';
        set_config('trophyfieldname', $trophyfieldname, 'enrol_trophy');
    }

    $fieldid = enrol_trophy_ensure_profile_field($trophyfieldname);

    // Reset any stale profile field balances left behind by a prior uninstall so the
    // custom profile field stays in sync with the freshly initialized balances table.
    if ($fieldid > 0) {
        $DB->set_field('user_info_data', 'data', '0', ['fieldid' => $fieldid]);
    }

    // Add "My Rewards & Trophies" link to Moodle's top-right user menu dropdown if not already present.
    $item = 'mywallet,enrol_trophy|/enrol/trophy/wallet.php';
    $existing = (string)get_config('core', 'customusermenuitems');
    if (strpos($existing, '/enrol/trophy/wallet.php') === false) {
        $updated = trim($existing) === '' ? $item : (rtrim($existing) . "\n" . $item);
        set_config('customusermenuitems', $updated);
    }

    return true;
}

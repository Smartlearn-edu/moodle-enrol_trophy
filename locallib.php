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
 * Backward-compatible procedural wrappers delegating to namespaced enrol_trophy\local services (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_trophy\local\currency_registry;
use enrol_trophy\local\enrol_evaluator;
use enrol_trophy\local\ledger_manager;

/**
 * Resolve a medal type into a normalized Free currency key.
 *
 * @param string $medaltype Preset key ('points' or 'trophy').
 * @param string|null $customname Unused in Free.
 * @return string Normalized currency key.
 */
function enrol_trophy_resolve_currency_key(string $medaltype, ?string $customname = ''): string {
    return currency_registry::resolve_key($medaltype, $customname);
}

/**
 * Render an HTML emoji icon for a currency.
 *
 * @param string $type Currency type.
 * @param string $size CSS size string.
 * @param string $extraclass Extra CSS class.
 * @return string
 */
function enrol_trophy_render_currency_icon(string $type, string $size = '24px', string $extraclass = ''): string {
    return currency_registry::render_icon($type, $size, $extraclass);
}

/**
 * Get medal preset types with labels.
 *
 * @return array
 */
function enrol_trophy_get_medal_types(): array {
    return currency_registry::get_medal_types();
}

/**
 * Get currency unit label.
 *
 * @param string $type Currency type.
 * @param float $amount Amount.
 * @param string $customname Unused in Free.
 * @return string
 */
function enrol_trophy_get_currency_label(
    string $type,
    float $amount = 1.0,
    string $customname = ''
): string {
    return currency_registry::get_label($type, $amount, $customname);
}

/**
 * Get formatted currency display string with icon.
 *
 * @param string $type Currency type.
 * @param string $customname Unused in Free.
 * @param float $amount Amount/count.
 * @param bool $includeicon Whether to include the icon prefix.
 * @return string
 */
function enrol_trophy_get_currency_display_name(
    string $type,
    string $customname = '',
    float $amount = 1.0,
    bool $includeicon = true
): string {
    return currency_registry::get_display_name($type, $customname, $amount, $includeicon);
}

/**
 * Format currency amount.
 *
 * @param string $type Currency type.
 * @param float $amount Amount.
 * @return string
 */
function enrol_trophy_format_currency_amount(string $type, float $amount): string {
    return currency_registry::format_amount($type, $amount);
}

/**
 * Format credit amount removing trailing zeros.
 *
 * @param float $credits Credit amount.
 * @return string
 */
function enrol_trophy_format_credits(float $credits): string {
    return currency_registry::format_credits($credits);
}

/**
 * Get category display name.
 *
 * @param int $categoryid Course category ID (0 for global).
 * @return string
 */
function enrol_trophy_get_category_name(int $categoryid): string {
    return currency_registry::get_category_name($categoryid);
}

/**
 * Get total site-wide balance for a user and currency.
 *
 * @param int $userid User ID.
 * @param string $type Currency type.
 * @return float
 */
function enrol_trophy_get_user_total_currency_balance(int $userid, string $type = 'points'): float {
    return ledger_manager::get_total_balance($userid, $type);
}

/**
 * Get the display scope name for enrolment gating UI.
 *
 * @param int $categoryid Course category ID.
 * @return string
 */
function enrol_trophy_get_scope_display_name(int $categoryid): string {
    return currency_registry::get_scope_display_name($categoryid);
}

/**
 * Get available Global currency/trophy balance for a user.
 *
 * @param int $userid User ID.
 * @param int $categoryid Category ID.
 * @param string $type Currency type.
 * @param bool $checkparents Unused in Free.
 * @return float
 */
function enrol_trophy_get_user_currency_balance(
    int $userid,
    int $categoryid,
    string $type = 'points',
    bool $checkparents = true
): float {
    return ledger_manager::get_balance($userid, $categoryid, $type, $checkparents);
}

/**
 * Get available points balance for a user (wrapper).
 *
 * @param int $userid User ID.
 * @param int $categoryid Course category ID.
 * @param bool $checkparents Unused in Free.
 * @return float
 */
function enrol_trophy_get_user_category_balance(int $userid, int $categoryid, bool $checkparents = true): float {
    return ledger_manager::get_balance($userid, $categoryid, 'points', $checkparents);
}

/**
 * Get all category credit balances for a user.
 *
 * @param int $userid User ID.
 * @param string $type Currency type.
 * @return array
 */
function enrol_trophy_get_user_category_balances(int $userid, string $type = 'points'): array {
    return ledger_manager::get_category_balances($userid, $type);
}

/**
 * Update user Global balance for points or trophies.
 *
 * @param int $userid User ID.
 * @param int $categoryid Category ID.
 * @param string $type Currency type.
 * @param float $amount Amount to add/subtract or set.
 * @param bool $isdelta True to add/subtract, false to set absolute value.
 * @param string $action Ledger action identifier.
 * @param int $referenceid Related entity ID.
 * @param string|null $reason Optional audit note.
 * @return float
 */
function enrol_trophy_update_user_currency_balance(
    int $userid,
    int $categoryid,
    string $type,
    float $amount,
    bool $isdelta = true,
    string $action = ledger_manager::ACTION_ADMIN_ADJUST,
    int $referenceid = 0,
    ?string $reason = null
): float {
    return ledger_manager::adjust_balance($userid, $categoryid, $type, $amount, $isdelta, $action, $referenceid, null, $reason);
}

/**
 * Update user points in Global balance (wrapper).
 *
 * @param int $userid User ID.
 * @param int $categoryid Category ID.
 * @param float $amount Amount to add/set.
 * @param bool $isdelta True to add/subtract, false to set.
 * @return float
 */
function enrol_trophy_update_user_category_balance(int $userid, int $categoryid, float $amount, bool $isdelta = true): float {
    return ledger_manager::adjust_balance($userid, $categoryid, 'points', $amount, $isdelta);
}

/**
 * Atomically deduct currency/trophies for a course enrolment.
 *
 * @param int $userid User ID.
 * @param int $categoryid Course category ID.
 * @param string $type Currency type.
 * @param float $cost Cost to deduct.
 * @param int $referenceid Enrol instance ID.
 * @return bool
 */
function enrol_trophy_deduct_user_currency(
    int $userid,
    int $categoryid,
    string $type,
    float $cost,
    int $referenceid = 0
): bool {
    return ledger_manager::deduct_waterfall(
        $userid,
        $categoryid,
        $type,
        $cost,
        ledger_manager::ACTION_ENROL_SPEND,
        $referenceid
    ) !== false;
}

/**
 * Atomically deduct credits for a course enrolment (points wrapper).
 *
 * @param int $userid User ID.
 * @param int $categoryid Course category ID.
 * @param float $cost Cost to deduct.
 * @param int $referenceid Enrol instance ID.
 * @return bool
 */
function enrol_trophy_deduct_user_credits(int $userid, int $categoryid, float $cost, int $referenceid = 0): bool {
    return enrol_trophy_deduct_user_currency($userid, $categoryid, 'points', (int)round($cost), $referenceid);
}

/**
 * Get current credits for a user (legacy wrapper).
 *
 * @param int $userid User ID.
 * @param string $fieldname Profile field shortname.
 * @return int
 */
function enrol_trophy_get_user_credits(int $userid, string $fieldname): int {
    global $DB;

    $total = ledger_manager::get_total_balance($userid, 'points');
    if ($total > 0) {
        return (int)round($total);
    }

    $fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => $fieldname]);
    if (!$fieldid) {
        return 0;
    }

    $credits = $DB->get_field('user_info_data', 'data', ['userid' => $userid, 'fieldid' => $fieldid]);
    return ($credits !== false && $credits !== null) ? (int)$credits : 0;
}

/**
 * Update user credits by adding or subtracting the specified amount (legacy wrapper).
 *
 * @param int $userid User ID.
 * @param string $fieldname Profile field shortname.
 * @param int $amount Delta amount.
 * @return bool
 */
function enrol_trophy_update_user_credits(int $userid, string $fieldname, int $amount): bool {
    return ledger_manager::adjust_balance($userid, 0, 'points', (float)$amount, true) >= 0;
}

/**
 * Check if a user profile field exists.
 *
 * @param string $fieldname Shortname of the profile field.
 * @return bool
 */
function enrol_trophy_profile_field_exists(string $fieldname): bool {
    global $DB;

    return $DB->record_exists('user_info_field', ['shortname' => $fieldname]);
}

/**
 * Ensure that the user profile field for trophies/credits exists and has correct parameters.
 *
 * @param string $fieldname Shortname of the profile field.
 * @return int ID of the profile field.
 */
function enrol_trophy_ensure_profile_field(string $fieldname = 'my_trophy'): int {
    global $DB;

    $field = $DB->get_record('user_info_field', ['shortname' => $fieldname]);
    if ($field) {
        $needsupdate = false;
        if ((int)$field->locked !== 1) {
            $field->locked = 1;
            $needsupdate = true;
        }
        if ((int)$field->param2 < 1) {
            $field->param1 = 30;
            $field->param2 = 2048;
            $needsupdate = true;
        }
        if ($needsupdate) {
            $DB->update_record('user_info_field', $field);
        }
        return (int)$field->id;
    }

    $category = $DB->get_record('user_info_category', ['id' => 1]);
    if (!$category) {
        $categories = $DB->get_records('user_info_category', null, 'sortorder ASC', 'id', 0, 1);
        if (!empty($categories)) {
            $category = reset($categories);
        } else {
            $newcategory = new stdClass();
            $newcategory->name = 'General';
            $newcategory->sortorder = 1;
            $newcategory->id = $DB->insert_record('user_info_category', $newcategory);
            $category = $newcategory;
        }
    }

    $newfield = new stdClass();
    $newfield->shortname = $fieldname;
    $newfield->name = 'Trophies & Points';
    $newfield->datatype = 'text';
    $newfield->description = 'Points and trophies for course enrollment';
    $newfield->descriptionformat = 1;
    $newfield->categoryid = (int)$category->id;
    $newfield->required = 0;
    $newfield->locked = 1;
    $newfield->visible = 1;
    $newfield->forceunique = 0;
    $newfield->signup = 0;
    $newfield->defaultdata = '0';
    $newfield->defaultdataformat = 0;
    $newfield->param1 = 30;
    $newfield->param2 = 2048;
    $newfield->param3 = 0;
    $newfield->param4 = null;
    $newfield->param5 = null;

    return (int)$DB->insert_record('user_info_field', $newfield);
}

/**
 * Retrieve the full wallet overview for a user.
 *
 * @param int $userid User ID.
 * @return stdClass
 */
function enrol_trophy_get_user_full_wallet(int $userid): stdClass {
    return ledger_manager::get_full_wallet($userid);
}

/**
 * Retrieve user's course completion reward history.
 *
 * @param int $userid User ID.
 * @param int $limit Max records.
 * @return array
 */
function enrol_trophy_get_user_rewards_history(int $userid, int $limit = 50): array {
    return ledger_manager::get_user_rewards_history($userid, $limit);
}

/**
 * Retrieve paginated ledger rows for a user.
 *
 * @param int $userid User ID.
 * @param int $limit Max records.
 * @param int $offset Row offset.
 * @return array
 */
function enrol_trophy_get_user_ledger(int $userid, int $limit = 50, int $offset = 0): array {
    return ledger_manager::get_user_ledger($userid, $limit, $offset);
}

/**
 * Retroactively synchronize and award uncredited past course completions for a single user.
 *
 * @param int $userid User ID.
 * @return array
 */
function enrol_trophy_sync_user_past_completions(int $userid): array {
    return ledger_manager::sync_user_past_completions($userid);
}

/**
 * Retroactively synchronize and award uncredited past completions for a course.
 *
 * @param int $courseid Course ID (0 for all courses).
 * @return array
 */
function enrol_trophy_sync_course_past_completions(int $courseid = 0): array {
    return ledger_manager::sync_course_past_completions($courseid);
}

/**
 * Normalize enrolment cost mode to supported Free strings.
 *
 * @param string|null $costmode Mode string.
 * @return string
 */
function enrol_trophy_normalize_costmode(?string $costmode): string {
    return enrol_evaluator::normalize_costmode($costmode);
}

/**
 * Normalize consumption mode to 'spend', 'hold', or 'auto'.
 *
 * @param string|null $mode Consumption mode string.
 * @param string $default Default fallback.
 * @return string
 */
function enrol_trophy_normalize_consumptionmode(?string $mode, string $default = 'spend'): string {
    return enrol_evaluator::normalize_consumptionmode($mode, $default);
}

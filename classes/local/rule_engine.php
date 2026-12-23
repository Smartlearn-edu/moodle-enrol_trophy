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

namespace enrol_trophy\local;

use stdClass;

/**
 * Per-activity completion Points earning engine (Free Community Edition).
 *
 * Supports uncapped inline per-activity Points configured via modedit.php.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rule_engine {
    /** @var string Activity completion trigger. */
    public const TRIGGER_ACTIVITY_COMPLETE = 'activity_complete';

    /** @var string Earn once per activity rule. */
    public const RECURRENCE_ONCE = 'once';

    /**
     * Decode optional JSON configuration safely.
     *
     * @param string|null $json JSON string.
     * @return array
     */
    public static function decode_config(?string $json): array {
        if (empty($json)) {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Get the targeted per-activity rule for a course module, if any.
     *
     * @param int $courseid Course ID.
     * @param int $cmid Course module ID.
     * @return stdClass|false
     */
    public static function get_cm_rule(int $courseid, int $cmid) {
        global $DB;

        if ($courseid <= 0 || $cmid <= 0) {
            return false;
        }
        return $DB->get_record('enrol_trophy_rules', [
            'courseid'    => $courseid,
            'cmid'        => $cmid,
            'triggertype' => self::TRIGGER_ACTIVITY_COMPLETE,
        ], '*', IGNORE_MULTIPLE);
    }

    /**
     * Synchronize per-activity Points reward from course/modedit.php.
     *
     * @param int $courseid Course ID.
     * @param int $cmid Course module ID.
     * @param string $modname Module name.
     * @param string $activityname Activity display name.
     * @param float|null $amount Null or <= 0 removes the rule; > 0 creates/updates it.
     * @param string $currencytype Ignored in Free (always 'points').
     * @param int $categoryid Ignored in Free (always 0 Global).
     * @param bool $requirepass Whether passing grade (completionstate === 2) is required.
     * @return void
     */
    public static function sync_coursemodule_rule(
        int $courseid,
        int $cmid,
        string $modname,
        string $activityname,
        ?float $amount,
        string $currencytype = 'points',
        int $categoryid = 0,
        bool $requirepass = false
    ): void {
        global $DB;

        if ($courseid <= 0 || $cmid <= 0) {
            return;
        }

        $existing = self::get_cm_rule($courseid, $cmid);
        $points = ($amount !== null) ? (int)round($amount) : 0;
        if ($points <= 0) {
            if ($existing) {
                $DB->delete_records('enrol_trophy_rules', ['id' => $existing->id]);
            }
            return;
        }

        $now = time();
        $record = new stdClass();
        $record->courseid = $courseid;
        $record->name = \core_text::substr(trim($activityname) !== '' ? trim($activityname) : ($modname . ' #' . $cmid), 0, 150);
        $record->triggertype = self::TRIGGER_ACTIVITY_COMPLETE;
        $record->cmid = $cmid;
        $record->currencytype = 'points';
        $record->amount = (float)$points;
        $record->categoryid = 0;
        $record->recurrencemode = self::RECURRENCE_ONCE;
        $record->cooldownseconds = 0;
        $record->maxgrants = 1;
        $record->configjson = json_encode(['requirepass' => $requirepass ? 1 : 0]);
        $record->enabled = 1;
        $record->timemodified = $now;

        if ($existing) {
            $record->id = (int)$existing->id;
            $DB->update_record('enrol_trophy_rules', $record);
        } else {
            $record->timecreated = $now;
            $DB->insert_record('enrol_trophy_rules', $record);
        }
    }

    /**
     * Evaluate inline activity_complete Points rules for a completed course module (zero N+1).
     *
     * @param int $courseid Course ID.
     * @param int $userid User ID.
     * @param int $cmid Course module ID.
     * @param int $completionstate Completion state (1 = complete, 2 = pass).
     * @param int $now Optional timestamp override.
     * @return array Awarded grant objects.
     */
    public static function evaluate_activity_completion(
        int $courseid,
        int $userid,
        int $cmid,
        int $completionstate,
        int $now = 0
    ): array {
        global $DB;

        if ($courseid <= 0 || $userid <= 0 || $cmid <= 0) {
            return [];
        }
        if ($completionstate !== 1 && $completionstate !== 2) {
            return [];
        }

        $rules = $DB->get_records('enrol_trophy_rules', [
            'courseid'    => $courseid,
            'cmid'        => $cmid,
            'triggertype' => self::TRIGGER_ACTIVITY_COMPLETE,
            'enabled'     => 1,
        ], 'id ASC');

        if (empty($rules)) {
            return [];
        }

        $ruleids = array_map('intval', array_keys($rules));
        [$rinsql, $rinparams] = $DB->get_in_or_equal($ruleids, SQL_PARAMS_NAMED, 'erid');
        $rinparams['courseid'] = $courseid;
        $rinparams['userid'] = $userid;
        $rinparams['cyclekey'] = self::RECURRENCE_ONCE;

        $existing = $DB->get_records_select(
            'enrol_trophy_rewards',
            "courseid = :courseid AND userid = :userid AND cyclekey = :cyclekey AND ruleid {$rinsql}",
            $rinparams,
            '',
            'id, ruleid'
        );
        $already = [];
        foreach ($existing as $ex) {
            $already[(int)$ex->ruleid] = true;
        }

        $grants = [];
        foreach ($rules as $rule) {
            $rid = (int)$rule->id;
            if (isset($already[$rid])) {
                continue;
            }
            $amount = (int)round((float)$rule->amount);
            if ($amount <= 0) {
                continue;
            }
            $cfg = self::decode_config($rule->configjson ?? null);
            if (!empty($cfg['requirepass']) && $completionstate !== 2) {
                continue;
            }
            $grants[] = [
                'ruleid'       => $rid,
                'cyclekey'     => self::RECURRENCE_ONCE,
                'rewardtype'   => 'points',
                'currencytype' => 'points',
                'categoryid'   => 0,
                'credits'      => (float)$amount,
                'reason'       => $rule->name,
            ];
        }

        if (empty($grants)) {
            return [];
        }

        return ledger_manager::grant_rule_rewards($userid, $courseid, $grants, ledger_manager::ACTION_ACTIVITY_REWARD);
    }
}

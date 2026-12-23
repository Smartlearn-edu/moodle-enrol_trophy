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

use context_course;
use context_system;
use core_course_category;
use stdClass;

/**
 * Atomic Global Wallet balance, waterfall deduction, double-entry ledger, and sync manager (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ledger_manager {
    /** @var string Course completion reward action. */
    public const ACTION_COURSE_REWARD = 'course_reward';

    /** @var string Activity completion reward action. */
    public const ACTION_ACTIVITY_REWARD = 'activity_reward';

    /** @var string Course enrolment currency spend action. */
    public const ACTION_ENROL_SPEND = 'enrol_spend';

    /** @var string Course enrolment prerequisite hold unlock action. */
    public const ACTION_ENROL_HOLD_UNLOCK = 'enrol_hold_unlock';

    /** @var string Admin/system balance adjustment action. */
    public const ACTION_ADMIN_ADJUST = 'admin_adjust';

    /** @var string Retroactive completion synchronization action. */
    public const ACTION_RETRO_SYNC = 'retro_sync';

    /**
     * Get total site-wide (Global) balance for a user and currency across all stored buckets.
     *
     * @param int $userid User ID.
     * @param string $type Currency key ('points' or 'trophy').
     * @return float Total available balance.
     */
    public static function get_total_balance(int $userid, string $type = 'points'): float {
        global $DB;

        $total = (float)$DB->get_field_select(
            'enrol_trophy_balances',
            'SUM(balance)',
            'userid = :userid AND currencytype = :currencytype',
            ['userid' => $userid, 'currencytype' => $type]
        );
        return max(0.0, round($total, 2));
    }

    /**
     * Get available Global balance for a user (keeps Pro-compatible signature).
     *
     * @param int $userid User ID.
     * @param int $categoryid Category ID (ignored in Free Global Wallet).
     * @param string $type Currency key ('points' or 'trophy').
     * @param bool $checkparents Unused in Free Global Wallet.
     * @return float Available balance.
     */
    public static function get_balance(
        int $userid,
        int $categoryid = 0,
        string $type = 'points',
        bool $checkparents = true
    ): float {
        return self::get_total_balance($userid, $type);
    }

    /**
     * Pre-fetch available Global balances across currencies for a user (single query).
     *
     * @param int $userid User ID.
     * @param int $categoryid Category ID (ignored in Free Global Wallet).
     * @param bool $checkparents Unused in Free Global Wallet.
     * @return array Associative array mapping currencytype => float balance.
     */
    public static function get_all_available_balances(
        int $userid,
        int $categoryid = 0,
        bool $checkparents = true
    ): array {
        global $DB;

        $sql = "SELECT currencytype, SUM(balance) AS total
                  FROM {enrol_trophy_balances}
                 WHERE userid = :userid
              GROUP BY currencytype";
        $records = $DB->get_records_sql($sql, ['userid' => $userid]);

        $balances = [];
        foreach ($records as $rec) {
            $balances[$rec->currencytype] = max(0.0, round((float)$rec->total, 2));
        }

        return $balances;
    }

    /**
     * Get category balance records for a user and currency (zero N+1).
     *
     * @param int $userid User ID.
     * @param string $type Currency key.
     * @return array Array of balance objects keyed by categoryid.
     */
    public static function get_category_balances(int $userid, string $type = 'points'): array {
        global $DB;

        $records = $DB->get_records('enrol_trophy_balances', [
            'userid'       => $userid,
            'currencytype' => $type,
        ], 'categoryid ASC');

        $catmap = core_course_category::make_categories_list();
        $balances = [];
        foreach ($records as $record) {
            $categoryid = (int)$record->categoryid;
            $bal = (float)$record->balance;
            $balances[$categoryid] = (object)[
                'categoryid'   => $categoryid,
                'categoryname' => currency_registry::get_category_name($categoryid, $catmap),
                'currencytype' => $record->currencytype,
                'balance'      => (int)$bal,
                'formatted'    => currency_registry::format_amount($type, $bal),
            ];
        }

        return $balances;
    }

    /**
     * Retrieve the full wallet overview for a user (zero N+1).
     *
     * @param int $userid User ID.
     * @return stdClass Object containing totalpoints, totaltrophies, and categories.
     */
    public static function get_full_wallet(int $userid): stdClass {
        global $DB;

        $wallet = new stdClass();
        $wallet->totalpoints = 0;
        $wallet->totaltrophies = 0;
        $wallet->categories = [];

        $records = $DB->get_records(
            'enrol_trophy_balances',
            ['userid' => $userid],
            'categoryid ASC, currencytype ASC'
        );

        $catmap = core_course_category::make_categories_list();

        foreach ($records as $rec) {
            $bal = (float)$rec->balance;
            if ($bal <= 0) {
                continue;
            }

            $catid = (int)$rec->categoryid;
            if (!isset($wallet->categories[$catid])) {
                $wallet->categories[$catid] = (object)[
                    'id'     => $catid,
                    'name'   => currency_registry::get_category_name($catid, $catmap),
                    'points' => 0,
                    'medals' => [],
                ];
            }

            if ($rec->currencytype === 'points') {
                $wallet->totalpoints += (int)$bal;
                $wallet->categories[$catid]->points += (int)$bal;
            } else {
                $wallet->totaltrophies += (int)$bal;
                $wallet->categories[$catid]->medals[] = (object)[
                    'type'        => 'trophy',
                    'amount'      => (int)$bal,
                    'displayname' => currency_registry::get_display_name('trophy', '', (int)$bal),
                ];
            }
        }

        return $wallet;
    }

    /**
     * Atomically adjust a user's Global balance and write an immutable ledger row.
     *
     * @param int $userid User ID.
     * @param int $categoryid Category ID (stored as 0 Global in Free).
     * @param string $type Currency type ('points' or 'trophy').
     * @param float $amount Amount to add/subtract or set.
     * @param bool $isdelta True to add/subtract, false to set absolute value.
     * @param string $action Ledger action identifier.
     * @param int $referenceid Related course/instance ID.
     * @param int|null $actorid Actor user ID (null uses current user).
     * @param string|null $reason Optional audit note.
     * @param string $component Source component.
     * @param bool $dispatchevent Whether to dispatch balance_adjusted event for admin adjustments.
     * @return float New Global balance.
     */
    public static function adjust_balance(
        int $userid,
        int $categoryid,
        string $type,
        float $amount,
        bool $isdelta = true,
        string $action = self::ACTION_ADMIN_ADJUST,
        int $referenceid = 0,
        ?int $actorid = null,
        ?string $reason = null,
        string $component = 'enrol_trophy',
        bool $dispatchevent = true
    ): float {
        $res = self::adjust_balance_with_receipt(
            $userid,
            $categoryid,
            $type,
            $amount,
            $isdelta,
            $action,
            $referenceid,
            $actorid,
            $reason,
            $component,
            $dispatchevent
        );
        return $res['balance'];
    }

    /**
     * Atomically adjust a user's Global balance and return both new balance and inserted ledger ID.
     *
     * @param int $userid User ID.
     * @param int $categoryid Category ID (normalized to 0 Global in Free).
     * @param string $type Currency type ('points' or 'trophy').
     * @param float $amount Amount or target balance.
     * @param bool $isdelta True to add/subtract, false to set.
     * @param string $action Ledger action.
     * @param int $referenceid Reference ID.
     * @param int|null $actorid Actor user ID.
     * @param string|null $reason Reason note.
     * @param string $component Component name.
     * @param bool $dispatchevent Whether to dispatch balance_adjusted event.
     * @return array{balance: float, ledgerid: int, delta: float}
     */
    public static function adjust_balance_with_receipt(
        int $userid,
        int $categoryid,
        string $type,
        float $amount,
        bool $isdelta = true,
        string $action = self::ACTION_ADMIN_ADJUST,
        int $referenceid = 0,
        ?int $actorid = null,
        ?string $reason = null,
        string $component = 'enrol_trophy',
        bool $dispatchevent = true
    ): array {
        global $DB, $USER;

        $categoryid = 0;
        $type = currency_registry::resolve_key($type);

        $lockfactory = \core\lock\lock_config::get_lock_factory('enrol_trophy');
        $lock = $lockfactory->get_lock("balance_{$userid}_{$type}", 5);
        if (!$lock) {
            return ['balance' => 0.0, 'ledgerid' => 0, 'delta' => 0.0];
        }

        $now = time();
        $resolvedactor = ($actorid !== null) ? $actorid : (int)($USER->id ?? 0);
        $cleanreason = ($reason !== null && trim($reason) !== '') ? \core_text::substr(trim($reason), 0, 255) : null;
        $ledgerid = 0;
        $newbalance = 0.0;
        $actualdelta = 0.0;

        $transaction = $DB->start_delegated_transaction();
        try {
            $record = $DB->get_record('enrol_trophy_balances', [
                'userid'       => $userid,
                'categoryid'   => 0,
                'currencytype' => $type,
            ]);

            $oldbalance = $record ? round((float)$record->balance, 2) : 0.0;
            $newbalance = $isdelta ? ($oldbalance + $amount) : $amount;
            $newbalance = max(0.0, round($newbalance, 2));
            $actualdelta = round($newbalance - $oldbalance, 2);

            if ($record) {
                $record->balance = $newbalance;
                $record->timemodified = $now;
                $DB->update_record('enrol_trophy_balances', $record);
            } else {
                $record = new stdClass();
                $record->userid = $userid;
                $record->categoryid = 0;
                $record->currencytype = $type;
                $record->balance = $newbalance;
                $record->timemodified = $now;
                $DB->insert_record('enrol_trophy_balances', $record);
            }

            $ledger = new stdClass();
            $ledger->userid = $userid;
            $ledger->categoryid = 0;
            $ledger->currencytype = $type;
            $ledger->delta = $actualdelta;
            $ledger->balanceafter = $newbalance;
            $ledger->action = $action;
            $ledger->component = $component;
            $ledger->referenceid = $referenceid;
            $ledger->actorid = $resolvedactor;
            $ledger->reason = $cleanreason;
            $ledger->timecreated = $now;
            $ledgerid = (int)$DB->insert_record('enrol_trophy_ledger', $ledger);

            if ($type === 'points') {
                self::sync_profile_field($userid);
            }

            $transaction->allow_commit();
            rank_manager::invalidate_user_cache($userid);
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $ignored) {
                // Transaction may already be rolled back.
            }
            return ['balance' => 0.0, 'ledgerid' => 0, 'delta' => 0.0];
        } finally {
            $lock->release();
        }

        if ($dispatchevent && $action === self::ACTION_ADMIN_ADJUST && $ledgerid > 0) {
            \enrol_trophy\event\balance_adjusted::create([
                'context'       => context_system::instance(),
                'objectid'      => $ledgerid,
                'userid'        => $resolvedactor,
                'relateduserid' => $userid,
                'other'         => [
                    'currencytype' => $type,
                    'categoryid'   => 0,
                    'delta'        => $actualdelta,
                    'balanceafter' => $newbalance,
                    'reason'       => $cleanreason ?? '',
                ],
            ])->trigger();
        }

        return ['balance' => $newbalance, 'ledgerid' => $ledgerid, 'delta' => $actualdelta];
    }

    /**
     * Bulk-adjust Global balance across multiple users in batch queries (zero N+1).
     *
     * @param array $userids List of user IDs.
     * @param int $categoryid Category ID (normalized to 0 Global in Free).
     * @param string $type Currency key.
     * @param float $amount Adjustment amount or target value.
     * @param bool $isdelta True to add/subtract, false to set absolute value.
     * @param string $action Ledger action identifier.
     * @param int|null $actorid Actor user ID.
     * @param string|null $reason Optional audit justification.
     * @return int Number of adjusted users.
     */
    public static function bulk_adjust_balances(
        array $userids,
        int $categoryid,
        string $type,
        float $amount,
        bool $isdelta = true,
        string $action = self::ACTION_ADMIN_ADJUST,
        ?int $actorid = null,
        ?string $reason = null
    ): int {
        global $DB, $USER;

        $categoryid = 0;
        $type = currency_registry::resolve_key($type);

        $userids = array_values(array_unique(array_filter(array_map('intval', $userids), function ($id) {
            return $id > 0;
        })));
        if (empty($userids)) {
            return 0;
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('enrol_trophy');
        $lock = $lockfactory->get_lock("bulk_balance_0_{$type}", 10);
        if (!$lock) {
            return 0;
        }

        $now = time();
        $resolvedactor = ($actorid !== null) ? $actorid : (int)($USER->id ?? 0);
        $cleanreason = ($reason !== null && trim($reason) !== '') ? \core_text::substr(trim($reason), 0, 255) : null;
        $eventrows = [];

        $transaction = $DB->start_delegated_transaction();
        try {
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'uid');
            $inparams['categoryid'] = 0;
            $inparams['currencytype'] = $type;

            $existing = $DB->get_records_select(
                'enrol_trophy_balances',
                "categoryid = :categoryid AND currencytype = :currencytype AND userid $insql",
                $inparams
            );
            $byuser = [];
            foreach ($existing as $rec) {
                $byuser[(int)$rec->userid] = $rec;
            }

            $updates = [];
            $inserts = [];
            $ledgerrows = [];

            foreach ($userids as $uid) {
                $rec = $byuser[$uid] ?? null;
                $oldbalance = $rec ? round((float)$rec->balance, 2) : 0.0;
                $newbalance = $isdelta ? ($oldbalance + $amount) : $amount;
                $newbalance = max(0.0, round($newbalance, 2));
                $delta = round($newbalance - $oldbalance, 2);

                if ($rec) {
                    $updates[(int)$rec->id] = $newbalance;
                } else {
                    $newrec = new stdClass();
                    $newrec->userid = $uid;
                    $newrec->categoryid = 0;
                    $newrec->currencytype = $type;
                    $newrec->balance = $newbalance;
                    $newrec->timemodified = $now;
                    $inserts[] = $newrec;
                }

                $ledger = new stdClass();
                $ledger->userid = $uid;
                $ledger->categoryid = 0;
                $ledger->currencytype = $type;
                $ledger->delta = $delta;
                $ledger->balanceafter = $newbalance;
                $ledger->action = $action;
                $ledger->component = 'enrol_trophy';
                $ledger->referenceid = 0;
                $ledger->actorid = $resolvedactor;
                $ledger->reason = $cleanreason;
                $ledger->timecreated = $now;
                $ledgerrows[] = $ledger;
            }

            if (!empty($updates)) {
                self::batch_update_balances($updates, $now);
            }
            if (!empty($inserts)) {
                $DB->insert_records('enrol_trophy_balances', $inserts);
            }
            if (!empty($ledgerrows)) {
                $DB->insert_records('enrol_trophy_ledger', $ledgerrows);
            }

            if ($type === 'points') {
                self::bulk_sync_profile_fields($userids);
            }

            [$evinsql, $evinparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'evuid');
            $evinparams['ts'] = $now;
            $evinparams['act'] = $action;
            $evinparams['catid'] = 0;
            $evinparams['ctype'] = $type;
            $evinparams['actor'] = $resolvedactor;
            $eventrows = $DB->get_records_select(
                'enrol_trophy_ledger',
                "timecreated = :ts AND action = :act AND categoryid = :catid AND currencytype = :ctype " .
                "AND actorid = :actor AND userid $evinsql",
                $evinparams,
                'id DESC',
                'id, userid, delta, balanceafter'
            );

            $transaction->allow_commit();
            foreach ($userids as $uid) {
                rank_manager::invalidate_user_cache($uid);
            }
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $ignored) {
                // Transaction may already be rolled back.
            }
            return 0;
        } finally {
            $lock->release();
        }

        $seenusers = [];
        $syscontext = context_system::instance();
        foreach ($eventrows as $evrow) {
            $uid = (int)$evrow->userid;
            if (isset($seenusers[$uid])) {
                continue;
            }
            $seenusers[$uid] = true;
            \enrol_trophy\event\balance_adjusted::create([
                'context'       => $syscontext,
                'objectid'      => (int)$evrow->id,
                'userid'        => $resolvedactor,
                'relateduserid' => $uid,
                'other'         => [
                    'currencytype' => $type,
                    'categoryid'   => 0,
                    'delta'        => (float)$evrow->delta,
                    'balanceafter' => (float)$evrow->balanceafter,
                    'reason'       => $cleanreason ?? '',
                ],
            ])->trigger();
        }

        return count($userids);
    }

    /**
     * Atomically deduct currency from Global (0) first, falling back to any legacy category buckets (zero N+1).
     *
     * @param int $userid User ID.
     * @param int $categoryid Course category ID (kept for compatibility).
     * @param string $type Currency type ('points' or 'trophy').
     * @param float $cost Cost to deduct.
     * @param string $action Ledger action identifier.
     * @param int $referenceid Related instance or course ID.
     * @param int|null $actorid Actor user ID.
     * @param string|null $reason Audit reason.
     * @param string $component Component name.
     * @return array|false Breakdown list of deducted buckets or false on failure.
     */
    public static function deduct_waterfall(
        int $userid,
        int $categoryid,
        string $type,
        float $cost,
        string $action = self::ACTION_ENROL_SPEND,
        int $referenceid = 0,
        ?int $actorid = null,
        ?string $reason = null,
        string $component = 'enrol_trophy'
    ) {
        global $DB, $USER;

        if ($cost <= 0.0) {
            return [];
        }

        $type = currency_registry::resolve_key($type);

        $lockfactory = \core\lock\lock_config::get_lock_factory('enrol_trophy');
        $lock = $lockfactory->get_lock("balance_{$userid}_{$type}", 5);
        if (!$lock) {
            return false;
        }

        $now = time();
        $resolvedactor = ($actorid !== null) ? $actorid : (int)($USER->id ?? $userid);
        $cleanreason = ($reason !== null && trim($reason) !== '') ? \core_text::substr(trim($reason), 0, 255) : null;
        $breakdown = [];

        $transaction = $DB->start_delegated_transaction();
        try {
            $rows = $DB->get_records_select(
                'enrol_trophy_balances',
                'userid = :userid AND currencytype = :currencytype AND balance > 0',
                ['userid' => $userid, 'currencytype' => $type],
                'categoryid ASC'
            );

            $bycat = [];
            foreach ($rows as $row) {
                $bycat[(int)$row->categoryid] = $row;
            }

            // Deduct from Global (0) first, then any legacy positive category buckets ASC.
            $deductorder = [0];
            foreach (array_keys($bycat) as $othercatid) {
                if ($othercatid !== 0) {
                    $deductorder[] = $othercatid;
                }
            }

            $remainingcost = round($cost, 2);
            $updates = [];
            $ledgerrows = [];

            foreach ($deductorder as $catid) {
                if ($remainingcost <= 0.0001) {
                    break;
                }
                if (!isset($bycat[$catid])) {
                    continue;
                }
                $rec = $bycat[$catid];
                $bal = (float)$rec->balance;
                if ($bal <= 0.0) {
                    continue;
                }

                $deduct = round(min($bal, $remainingcost), 2);
                $newbal = max(0.0, round($bal - $deduct, 2));
                $updates[(int)$rec->id] = $newbal;

                $ledger = new stdClass();
                $ledger->userid = $userid;
                $ledger->categoryid = $catid;
                $ledger->currencytype = $type;
                $ledger->delta = -$deduct;
                $ledger->balanceafter = $newbal;
                $ledger->action = $action;
                $ledger->component = $component;
                $ledger->referenceid = $referenceid;
                $ledger->actorid = $resolvedactor;
                $ledger->reason = $cleanreason;
                $ledger->timecreated = $now;
                $ledgerrows[] = $ledger;

                $breakdown[] = [
                    'categoryid'   => $catid,
                    'currencytype' => $type,
                    'deducted'     => $deduct,
                    'balanceafter' => $newbal,
                ];

                $remainingcost = round($remainingcost - $deduct, 2);
            }

            if ($remainingcost > 0.0001) {
                $transaction->allow_commit();
                return false;
            }

            if (!empty($updates)) {
                self::batch_update_balances($updates, $now);
            }
            if (!empty($ledgerrows)) {
                $DB->insert_records('enrol_trophy_ledger', $ledgerrows);
            }

            if ($type === 'points') {
                self::sync_profile_field($userid);
            }

            $transaction->allow_commit();
            rank_manager::invalidate_user_cache($userid);
            return $breakdown;
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $ignored) {
                // Transaction may already be rolled back.
            }
            return false;
        } finally {
            $lock->release();
        }
    }

    /**
     * Log a non-consumable prerequisite hold unlock into the immutable ledger (delta = 0.00).
     *
     * @param int $userid User ID.
     * @param int $categoryid Category ID (stored as 0 Global in Free).
     * @param string $type Currency type.
     * @param float $required Required prerequisite threshold.
     * @param int $referenceid Enrol instance ID.
     * @param int|null $actorid Actor ID.
     * @param string|null $reason Optional audit note.
     * @return int Inserted ledger ID.
     */
    public static function record_hold_unlock(
        int $userid,
        int $categoryid,
        string $type,
        float $required,
        int $referenceid,
        ?int $actorid = null,
        ?string $reason = null
    ): int {
        global $DB, $USER;

        $type = currency_registry::resolve_key($type);
        $balance = self::get_total_balance($userid, $type);
        $now = time();
        $resolvedactor = ($actorid !== null) ? $actorid : (int)($USER->id ?? $userid);
        $note = $reason ?? ('Prerequisite verified: ' . currency_registry::format_credits($required) . ' ' . $type);

        $ledger = new stdClass();
        $ledger->userid = $userid;
        $ledger->categoryid = 0;
        $ledger->currencytype = $type;
        $ledger->delta = 0.00;
        $ledger->balanceafter = $balance;
        $ledger->action = self::ACTION_ENROL_HOLD_UNLOCK;
        $ledger->component = 'enrol_trophy';
        $ledger->referenceid = $referenceid;
        $ledger->actorid = $resolvedactor;
        $ledger->reason = \core_text::substr($note, 0, 255);
        $ledger->timecreated = $now;

        return (int)$DB->insert_record('enrol_trophy_ledger', $ledger);
    }

    /**
     * Get paginated ledger entries for a single user (zero N+1).
     *
     * @param int $userid User ID.
     * @param int $limit Max rows.
     * @param int $offset Row offset.
     * @param string|null $currencytype Optional currency filter.
     * @param string|null $action Optional action filter.
     * @return array
     */
    public static function get_user_ledger(
        int $userid,
        int $limit = 50,
        int $offset = 0,
        ?string $currencytype = null,
        ?string $action = null
    ): array {
        global $DB;

        $where = ['userid = :userid'];
        $params = ['userid' => $userid];

        if (!empty($currencytype)) {
            $where[] = 'currencytype = :currencytype';
            $params['currencytype'] = $currencytype;
        }
        if (!empty($action)) {
            $where[] = 'action = :action';
            $params['action'] = $action;
        }

        $wheresql = implode(' AND ', $where);
        $records = $DB->get_records_select(
            'enrol_trophy_ledger',
            $wheresql,
            $params,
            'timecreated DESC, id DESC',
            '*',
            $offset,
            $limit
        );

        $catmap = core_course_category::make_categories_list();
        foreach ($records as $rec) {
            $rec->categoryname = currency_registry::get_category_name((int)$rec->categoryid, $catmap);
        }

        return $records;
    }

    /**
     * Count total ledger entries for a user.
     *
     * @param int $userid User ID.
     * @param string|null $currencytype Optional currency filter.
     * @param string|null $action Optional action filter.
     * @return int
     */
    public static function count_user_ledger(
        int $userid,
        ?string $currencytype = null,
        ?string $action = null
    ): int {
        global $DB;

        $where = ['userid = :userid'];
        $params = ['userid' => $userid];

        if (!empty($currencytype)) {
            $where[] = 'currencytype = :currencytype';
            $params['currencytype'] = $currencytype;
        }
        if (!empty($action)) {
            $where[] = 'action = :action';
            $params['action'] = $action;
        }

        return (int)$DB->count_records_select('enrol_trophy_ledger', implode(' AND ', $where), $params);
    }

    /**
     * Get course completion reward history for a user (single JOIN query).
     *
     * @param int $userid User ID.
     * @param int $limit Max rows.
     * @return array
     */
    public static function get_user_rewards_history(int $userid, int $limit = 50): array {
        global $DB;

        $sql = "SELECT r.*, c.fullname AS coursename, c.id AS cid
                  FROM {enrol_trophy_rewards} r
                  JOIN {course} c ON c.id = r.courseid
                 WHERE r.userid = :userid
              ORDER BY r.timecreated DESC, r.id DESC";

        return $DB->get_records_sql($sql, ['userid' => $userid], 0, $limit);
    }

    /**
     * Sync a single user's total points to their Moodle custom profile field.
     *
     * @param int $userid User ID.
     * @return void
     */
    public static function sync_profile_field(int $userid): void {
        global $DB;

        $plugin = enrol_get_plugin('trophy');
        $fieldname = ($plugin ? $plugin->get_config('trophyfieldname') : '') ?: 'my_trophy';
        $totalpoints = (int)$DB->get_field_select(
            'enrol_trophy_balances',
            'SUM(balance)',
            'userid = :userid AND currencytype = :type',
            ['userid' => $userid, 'type' => 'points']
        );
        $fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => $fieldname]);
        if (!$fieldid) {
            return;
        }
        if ($profiledata = $DB->get_record('user_info_data', ['userid' => $userid, 'fieldid' => $fieldid])) {
            $profiledata->data = (string)$totalpoints;
            $DB->update_record('user_info_data', $profiledata);
        } else if ($totalpoints > 0) {
            $profiledata = new stdClass();
            $profiledata->userid = $userid;
            $profiledata->fieldid = $fieldid;
            $profiledata->data = (string)$totalpoints;
            $profiledata->dataformat = 0;
            $DB->insert_record('user_info_data', $profiledata);
        }
    }

    /**
     * Sync points profile field for multiple users in batch queries (zero N+1).
     *
     * @param array $userids List of user IDs.
     * @return void
     */
    private static function bulk_sync_profile_fields(array $userids): void {
        global $DB;

        if (empty($userids)) {
            return;
        }

        $plugin = enrol_get_plugin('trophy');
        $fieldname = ($plugin ? $plugin->get_config('trophyfieldname') : '') ?: 'my_trophy';
        $fieldid = (int)$DB->get_field('user_info_field', 'id', ['shortname' => $fieldname]);
        if (!$fieldid) {
            return;
        }

        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'puid');
        $inparams['type'] = 'points';
        $totals = $DB->get_records_sql(
            "SELECT userid, SUM(balance) AS totalpoints
               FROM {enrol_trophy_balances}
              WHERE currencytype = :type AND userid $insql
           GROUP BY userid",
            $inparams
        );

        [$dinsql, $dinparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'duid');
        $dinparams['fieldid'] = $fieldid;
        $existingdata = $DB->get_records_select(
            'user_info_data',
            "fieldid = :fieldid AND userid $dinsql",
            $dinparams,
            '',
            'id, userid'
        );
        $databyuser = [];
        foreach ($existingdata as $drec) {
            $databyuser[(int)$drec->userid] = (int)$drec->id;
        }

        $updates = [];
        $inserts = [];
        foreach ($userids as $uid) {
            $totalpoints = isset($totals[$uid]) ? (int)round((float)$totals[$uid]->totalpoints) : 0;
            if (isset($databyuser[$uid])) {
                $updates[$databyuser[$uid]] = (string)$totalpoints;
            } else if ($totalpoints > 0) {
                $profiledata = new stdClass();
                $profiledata->userid = $uid;
                $profiledata->fieldid = $fieldid;
                $profiledata->data = (string)$totalpoints;
                $profiledata->dataformat = 0;
                $inserts[] = $profiledata;
            }
        }

        if (!empty($updates)) {
            $cases = [];
            foreach ($updates as $id => $val) {
                $cases[] = sprintf("WHEN %d THEN '%d'", (int)$id, (int)$val);
            }
            $casesql = implode(' ', $cases);
            [$updsql, $updparams] = $DB->get_in_or_equal(array_keys($updates), SQL_PARAMS_NAMED, 'udid');
            $DB->execute("UPDATE {user_info_data} SET data = CASE id {$casesql} END WHERE id {$updsql}", $updparams);
        }
        if (!empty($inserts)) {
            $DB->insert_records('user_info_data', $inserts);
        }
    }

    /**
     * Retroactively synchronize and award uncredited past course completions for a single user (zero N+1).
     *
     * @param int $userid User ID.
     * @return array Summary counts.
     */
    public static function sync_user_past_completions(int $userid): array {
        if ($userid <= 0) {
            return [
                'rewardscount' => 0,
                'totalpoints'  => 0,
                'totalmedals'  => 0,
            ];
        }
        $res = self::sync_completions($userid, 0);
        return [
            'rewardscount' => $res['rewardscount'],
            'totalpoints'  => $res['totalpoints'],
            'totalmedals'  => $res['totalmedals'],
        ];
    }

    /**
     * Retroactively synchronize uncredited past completions for a course (zero N+1).
     *
     * @param int $courseid Course ID (0 for all courses).
     * @return array Summary array.
     */
    public static function sync_course_past_completions(int $courseid = 0): array {
        return self::sync_completions(null, $courseid);
    }

    /**
     * Shared zero-N+1 batch completion reward synchronizer (Global Wallet, Points + Trophy).
     *
     * @param int|null $userid Optional single user ID filter.
     * @param int $courseid Optional course ID filter (0 for all).
     * @return array Summary counts.
     */
    private static function sync_completions(?int $userid = null, int $courseid = 0): array {
        global $DB;

        $summary = [
            'userscount'   => 0,
            'rewardscount' => 0,
            'totalpoints'  => 0,
            'totalmedals'  => 0,
        ];

        $where = ['cc.timecompleted IS NOT NULL', 'cc.timecompleted > 0'];
        $params = [];
        if ($userid !== null && $userid > 0) {
            $where[] = 'cc.userid = :userid';
            $params['userid'] = $userid;
        }
        if ($courseid > 0) {
            $where[] = 'cc.course = :courseid';
            $params['courseid'] = $courseid;
        }

        $wheresql = implode(' AND ', $where);
        $sql = "SELECT cc.id AS compid, cc.userid, cc.course AS courseid, cc.timecompleted
                  FROM {course_completions} cc
                 WHERE {$wheresql}";
        $completions = $DB->get_records_sql($sql, $params);
        if (empty($completions)) {
            return $summary;
        }

        $courseids = [];
        $userids = [];
        foreach ($completions as $comp) {
            $courseids[(int)$comp->courseid] = (int)$comp->courseid;
            $userids[(int)$comp->userid] = (int)$comp->userid;
        }
        $courseids = array_values($courseids);
        $userids = array_values($userids);

        [$cinsql, $cinparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');
        $courserecs = $DB->get_records_select('enrol_trophy_courses', "courseid $cinsql", $cinparams, '', '*');
        $configbycourse = [];
        foreach ($courserecs as $crec) {
            $configbycourse[(int)$crec->courseid] = $crec;
        }

        [$rcinsql, $rcinparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'rcid');
        [$ruinsql, $ruinparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'ruid');
        $existingrewards = $DB->get_records_select(
            'enrol_trophy_rewards',
            "ruleid = 0 AND cyclekey = :cyclekey AND courseid $rcinsql AND userid $ruinsql",
            array_merge($rcinparams, $ruinparams, ['cyclekey' => 'once']),
            '',
            'id, userid, courseid, rewardtype'
        );
        $awardedmap = [];
        foreach ($existingrewards as $ex) {
            $awardedmap[(int)$ex->userid . ':' . (int)$ex->courseid . ':' . $ex->rewardtype] = true;
        }

        [$lcinsql, $linparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'lcid');
        $linparams['status'] = ENROL_INSTANCE_ENABLED;
        $legacyrecs = $DB->get_records_sql(
            "SELECT et.id, e.courseid, et.creditreward
               FROM {enrol_trophy} et
               JOIN {enrol} e ON e.id = et.instance
              WHERE e.courseid $lcinsql
                AND e.status = :status
                AND et.creditreward > 0",
            $linparams
        );
        $legacybycourse = [];
        foreach ($legacyrecs as $lrec) {
            if (!isset($legacybycourse[(int)$lrec->courseid])) {
                $legacybycourse[(int)$lrec->courseid] = (int)$lrec->creditreward;
            }
        }

        $pending = [];
        foreach ($completions as $comp) {
            $uid = (int)$comp->userid;
            $cid = (int)$comp->courseid;
            $courserec = $configbycourse[$cid] ?? null;

            $givepoints = false;
            $pointreward = 0;
            $givemedal = false;
            $medalreward = 0;

            if ($courserec) {
                if (!empty($courserec->givepoints)) {
                    $givepoints = true;
                    $pointreward = (int)($courserec->pointreward ?? 0);
                } else if (!empty($courserec->creditreward) && $courserec->creditreward > 0) {
                    $givepoints = true;
                    $pointreward = (int)$courserec->creditreward;
                }

                if (!empty($courserec->givemedal) && !empty($courserec->medalreward)) {
                    $givemedal = true;
                    $medalreward = (int)$courserec->medalreward;
                }
            }

            if (!$givepoints && !$givemedal && !empty($legacybycourse[$cid])) {
                $givepoints = true;
                $pointreward = $legacybycourse[$cid];
            }

            if ($givepoints && $pointreward > 0 && empty($awardedmap["{$uid}:{$cid}:points"])) {
                $awardedmap["{$uid}:{$cid}:points"] = true;
                $pending[] = [
                    'userid'       => $uid,
                    'courseid'     => $cid,
                    'categoryid'   => 0,
                    'rewardtype'   => 'points',
                    'currencytype' => 'points',
                    'credits'      => $pointreward,
                ];
            }

            if ($givemedal && $medalreward > 0 && empty($awardedmap["{$uid}:{$cid}:medal"])) {
                $awardedmap["{$uid}:{$cid}:medal"] = true;
                $pending[] = [
                    'userid'       => $uid,
                    'courseid'     => $cid,
                    'categoryid'   => 0,
                    'rewardtype'   => 'medal',
                    'currencytype' => 'trophy',
                    'credits'      => $medalreward,
                ];
            }
        }

        if (empty($pending)) {
            return $summary;
        }

        $lockkey = ($userid !== null && $userid > 0) ? "sync_user_{$userid}" : "sync_course_{$courseid}";
        $lockfactory = \core\lock\lock_config::get_lock_factory('enrol_trophy');
        $lock = $lockfactory->get_lock($lockkey, 10);
        if (!$lock) {
            return $summary;
        }

        $now = time();
        $events = [];
        $grantuserids = [];
        $transaction = $DB->start_delegated_transaction();
        try {
            $rewardinserts = [];
            $deltas = [];
            $grantcourseids = [];
            $pointsuserids = [];

            foreach ($pending as $grant) {
                $uid = $grant['userid'];
                $cid = $grant['courseid'];
                $grantuserids[$uid] = $uid;
                $grantcourseids[$cid] = $cid;

                $reward = new stdClass();
                $reward->courseid = $cid;
                $reward->userid = $uid;
                $reward->categoryid = 0;
                $reward->rewardtype = $grant['rewardtype'];
                $reward->medaltype = ($grant['rewardtype'] === 'medal') ? 'trophy' : null;
                $reward->credits = $grant['credits'];
                $reward->cyclekey = 'once';
                $reward->ruleid = 0;
                $reward->timecreated = $now;
                $rewardinserts[] = $reward;

                $bucketkey = $uid . ':0:' . $grant['currencytype'];
                $deltas[$bucketkey] = ($deltas[$bucketkey] ?? 0.0) + (float)$grant['credits'];
                if ($grant['currencytype'] === 'points') {
                    $pointsuserids[$uid] = $uid;
                }
            }

            $grantuserids = array_values($grantuserids);
            $grantcourseids = array_values($grantcourseids);

            $DB->insert_records('enrol_trophy_rewards', $rewardinserts);

            [$buinsql, $buinparams] = $DB->get_in_or_equal($grantuserids, SQL_PARAMS_NAMED, 'buid');
            $curbalances = $DB->get_records_select(
                'enrol_trophy_balances',
                "categoryid = 0 AND userid $buinsql",
                $buinparams
            );
            $balbykey = [];
            foreach ($curbalances as $brec) {
                $balbykey[(int)$brec->userid . ':0:' . $brec->currencytype] = $brec;
            }

            $running = [];
            foreach ($deltas as $bucketkey => $unused) {
                $running[$bucketkey] = isset($balbykey[$bucketkey]) ? round((float)$balbykey[$bucketkey]->balance, 2) : 0.0;
            }

            $ledgerrows = [];
            foreach ($pending as $grant) {
                $bucketkey = $grant['userid'] . ':0:' . $grant['currencytype'];
                $running[$bucketkey] = round($running[$bucketkey] + (float)$grant['credits'], 2);

                $ledger = new stdClass();
                $ledger->userid = $grant['userid'];
                $ledger->categoryid = 0;
                $ledger->currencytype = $grant['currencytype'];
                $ledger->delta = (float)$grant['credits'];
                $ledger->balanceafter = $running[$bucketkey];
                $ledger->action = self::ACTION_RETRO_SYNC;
                $ledger->component = 'enrol_trophy';
                $ledger->referenceid = $grant['courseid'];
                $ledger->actorid = 0;
                $ledger->reason = null;
                $ledger->timecreated = $now;
                $ledgerrows[] = $ledger;

                $summary['rewardscount']++;
                if ($grant['rewardtype'] === 'points') {
                    $summary['totalpoints'] += (int)$grant['credits'];
                } else {
                    $summary['totalmedals'] += (int)$grant['credits'];
                }
            }
            $summary['userscount'] = count($grantuserids);

            $updates = [];
            $balinserts = [];
            foreach ($deltas as $bucketkey => $unused) {
                [$uidstr, $catstr, $ctype] = explode(':', $bucketkey, 3);
                if (isset($balbykey[$bucketkey])) {
                    $updates[(int)$balbykey[$bucketkey]->id] = $running[$bucketkey];
                } else {
                    $newbal = new stdClass();
                    $newbal->userid = (int)$uidstr;
                    $newbal->categoryid = 0;
                    $newbal->currencytype = $ctype;
                    $newbal->balance = $running[$bucketkey];
                    $newbal->timemodified = $now;
                    $balinserts[] = $newbal;
                }
            }

            if (!empty($updates)) {
                self::batch_update_balances($updates, $now);
            }
            if (!empty($balinserts)) {
                $DB->insert_records('enrol_trophy_balances', $balinserts);
            }
            if (!empty($ledgerrows)) {
                $DB->insert_records('enrol_trophy_ledger', $ledgerrows);
            }

            if (!empty($pointsuserids)) {
                self::bulk_sync_profile_fields(array_values($pointsuserids));
            }

            [$evuinsql, $evuinparams] = $DB->get_in_or_equal($grantuserids, SQL_PARAMS_NAMED, 'evuid');
            $evuinparams['ts'] = $now;
            $events = $DB->get_records_select(
                'enrol_trophy_rewards',
                "timecreated = :ts AND userid $evuinsql",
                $evuinparams,
                'id ASC'
            );

            [$ctxsql, $ctxparams] = $DB->get_in_or_equal($grantcourseids, SQL_PARAMS_NAMED, 'ctxc');
            $ctxparams['ctxlevel'] = CONTEXT_COURSE;
            $ctxcols = \context_helper::get_preload_record_columns_sql('ctx');
            $ctxrecs = $DB->get_records_sql(
                "SELECT ctx.id, {$ctxcols}
                   FROM {context} ctx
                  WHERE ctx.contextlevel = :ctxlevel AND ctx.instanceid {$ctxsql}",
                $ctxparams
            );
            foreach ($ctxrecs as $ctxrec) {
                \context_helper::preload_from_record($ctxrec);
            }

            $transaction->allow_commit();
            foreach ($grantuserids as $uid) {
                rank_manager::invalidate_user_cache($uid);
            }
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $ignored) {
                // Transaction may already be rolled back.
            }
            return [
                'userscount'   => 0,
                'rewardscount' => 0,
                'totalpoints'  => 0,
                'totalmedals'  => 0,
            ];
        } finally {
            $lock->release();
        }

        foreach ($events as $evrow) {
            $ctype = ($evrow->rewardtype === 'medal') ? 'trophy' : 'points';
            \enrol_trophy\event\reward_awarded::create([
                'context'       => context_course::instance((int)$evrow->courseid),
                'objectid'      => (int)$evrow->id,
                'relateduserid' => (int)$evrow->userid,
                'other'         => [
                    'currencytype' => $ctype,
                    'categoryid'   => 0,
                    'amount'       => (float)$evrow->credits,
                ],
            ])->trigger();
        }

        return $summary;
    }

    /**
     * Atomically record course completion rewards, Global balance updates, and ledger rows in batch (zero N+1).
     *
     * @param int $userid Recipient user ID.
     * @param int $courseid Completed course ID.
     * @param array $grants List of reward grant specs (rewardtype, currencytype, credits).
     * @return array List of awarded grant objects with rewardid and updated Global balance.
     */
    public static function grant_course_rewards(int $userid, int $courseid, array $grants): array {
        global $DB;

        if ($userid <= 0 || $courseid <= 0 || empty($grants)) {
            return [];
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('enrol_trophy');
        $lock = $lockfactory->get_lock("rewards_{$userid}_{$courseid}", 5);
        if (!$lock) {
            return [];
        }

        $now = time();
        $awarded = [];
        $transaction = $DB->start_delegated_transaction();
        try {
            $already = $DB->get_records_menu(
                'enrol_trophy_rewards',
                ['courseid' => $courseid, 'userid' => $userid, 'ruleid' => 0, 'cyclekey' => 'once'],
                '',
                'rewardtype, id'
            );

            $pendinggrants = [];
            foreach ($grants as $grant) {
                if (empty($already[$grant['rewardtype']])) {
                    $pendinggrants[] = $grant;
                }
            }

            if (empty($pendinggrants)) {
                $transaction->allow_commit();
                return [];
            }

            $rewardinserts = [];
            $haspoints = false;
            foreach ($pendinggrants as $grant) {
                $ctype = currency_registry::resolve_key($grant['currencytype'] ?? $grant['rewardtype']);
                $reward = new stdClass();
                $reward->courseid = $courseid;
                $reward->userid = $userid;
                $reward->categoryid = 0;
                $reward->rewardtype = $grant['rewardtype'];
                $reward->medaltype = ($grant['rewardtype'] === 'medal') ? 'trophy' : null;
                $reward->credits = (float)$grant['credits'];
                $reward->cyclekey = 'once';
                $reward->ruleid = 0;
                $reward->timecreated = $now;
                $rewardinserts[] = $reward;
                if ($ctype === 'points') {
                    $haspoints = true;
                }
            }
            $DB->insert_records('enrol_trophy_rewards', $rewardinserts);

            $existing = $DB->get_records('enrol_trophy_balances', ['userid' => $userid, 'categoryid' => 0]);
            $balbykey = [];
            foreach ($existing as $rec) {
                $balbykey[$rec->currencytype] = $rec;
            }

            $globalname = get_string('globalcategory', 'enrol_trophy');
            $running = [];
            $balanceupdates = [];
            $balanceinserts = [];
            $ledgerinserts = [];

            foreach ($pendinggrants as $grant) {
                $ctype = currency_registry::resolve_key($grant['currencytype'] ?? $grant['rewardtype']);
                $delta = round((float)$grant['credits'], 2);

                if (!isset($running[$ctype])) {
                    $running[$ctype] = isset($balbykey[$ctype]) ? round((float)$balbykey[$ctype]->balance, 2) : 0.0;
                }
                $running[$ctype] = round($running[$ctype] + $delta, 2);

                if (isset($balbykey[$ctype])) {
                    $balanceupdates[(int)$balbykey[$ctype]->id] = $running[$ctype];
                } else if (!isset($balanceinserts[$ctype])) {
                    $balanceinserts[$ctype] = (object)[
                        'userid'       => $userid,
                        'categoryid'   => 0,
                        'currencytype' => $ctype,
                        'balance'      => $running[$ctype],
                        'timemodified' => $now,
                    ];
                } else {
                    $balanceinserts[$ctype]->balance = $running[$ctype];
                }

                $ledgerinserts[] = (object)[
                    'userid'       => $userid,
                    'categoryid'   => 0,
                    'currencytype' => $ctype,
                    'delta'        => $delta,
                    'balanceafter' => $running[$ctype],
                    'action'       => self::ACTION_COURSE_REWARD,
                    'component'    => 'enrol_trophy',
                    'referenceid'  => $courseid,
                    'actorid'      => 0,
                    'reason'       => null,
                    'timecreated'  => $now,
                ];

                $awarded[] = (object)[
                    'rewardid'     => 0,
                    'rewardtype'   => $grant['rewardtype'],
                    'currencytype' => $ctype,
                    'categoryid'   => 0,
                    'categoryname' => $globalname,
                    'amount'       => $delta,
                    'newbalance'   => $running[$ctype],
                ];
            }

            self::batch_update_balances($balanceupdates, $now);
            if (!empty($balanceinserts)) {
                $DB->insert_records('enrol_trophy_balances', array_values($balanceinserts));
            }
            $DB->insert_records('enrol_trophy_ledger', $ledgerinserts);
            if ($haspoints) {
                self::sync_profile_field($userid);
            }

            $insertedrewards = $DB->get_records(
                'enrol_trophy_rewards',
                ['userid' => $userid, 'courseid' => $courseid, 'ruleid' => 0, 'cyclekey' => 'once'],
                '',
                'id, rewardtype'
            );
            $idbytype = [];
            foreach ($insertedrewards as $rrec) {
                $idbytype[$rrec->rewardtype] = (int)$rrec->id;
            }
            foreach ($awarded as $item) {
                $item->rewardid = $idbytype[$item->rewardtype] ?? 0;
            }

            $transaction->allow_commit();
            rank_manager::invalidate_user_cache($userid);
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $ignored) {
                // Transaction may already be rolled back.
            }
            return [];
        } finally {
            $lock->release();
        }

        return $awarded;
    }

    /**
     * Atomically record rule-triggered activity completion rewards (zero N+1).
     *
     * @param int $userid Recipient user ID.
     * @param int $courseid Course ID.
     * @param array $grants List of rule grant specs.
     * @param string $action Ledger action constant.
     * @return array List of awarded grant objects.
     */
    public static function grant_rule_rewards(
        int $userid,
        int $courseid,
        array $grants,
        string $action = self::ACTION_ACTIVITY_REWARD
    ): array {
        global $DB;

        if ($userid <= 0 || $courseid <= 0 || empty($grants)) {
            return [];
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('enrol_trophy');
        $lock = $lockfactory->get_lock("rule_rewards_{$userid}_{$courseid}", 5);
        if (!$lock) {
            return [];
        }

        $now = time();
        $awarded = [];
        $transaction = $DB->start_delegated_transaction();
        try {
            $ruleids = array_values(array_unique(array_map(function ($g) {
                return (int)$g['ruleid'];
            }, $grants)));
            [$rinsql, $rinparams] = $DB->get_in_or_equal($ruleids, SQL_PARAMS_NAMED, 'rid');
            $rinparams['courseid'] = $courseid;
            $rinparams['userid'] = $userid;

            $existingrows = $DB->get_records_select(
                'enrol_trophy_rewards',
                "courseid = :courseid AND userid = :userid AND ruleid {$rinsql}",
                $rinparams,
                '',
                'id, ruleid, cyclekey, rewardtype'
            );
            $alreadymap = [];
            foreach ($existingrows as $ex) {
                $alreadymap[(int)$ex->ruleid . ':' . $ex->cyclekey . ':' . $ex->rewardtype] = true;
            }

            $pending = [];
            foreach ($grants as $grant) {
                $key = (int)$grant['ruleid'] . ':' . $grant['cyclekey'] . ':' . $grant['rewardtype'];
                if (empty($alreadymap[$key])) {
                    $alreadymap[$key] = true;
                    $pending[] = $grant;
                }
            }

            if (empty($pending)) {
                $transaction->allow_commit();
                return [];
            }

            $rewardinserts = [];
            $haspoints = false;
            foreach ($pending as $grant) {
                $ctype = currency_registry::resolve_key($grant['currencytype'] ?? $grant['rewardtype']);
                $reward = new stdClass();
                $reward->courseid = $courseid;
                $reward->userid = $userid;
                $reward->categoryid = 0;
                $reward->rewardtype = $grant['rewardtype'];
                $reward->medaltype = ($grant['rewardtype'] === 'medal') ? 'trophy' : null;
                $reward->credits = round((float)$grant['credits'], 2);
                $reward->cyclekey = $grant['cyclekey'];
                $reward->ruleid = (int)$grant['ruleid'];
                $reward->timecreated = $now;
                $rewardinserts[] = $reward;
                if ($ctype === 'points') {
                    $haspoints = true;
                }
            }
            $DB->insert_records('enrol_trophy_rewards', $rewardinserts);

            $existingbal = $DB->get_records('enrol_trophy_balances', ['userid' => $userid, 'categoryid' => 0]);
            $balbykey = [];
            foreach ($existingbal as $rec) {
                $balbykey[$rec->currencytype] = $rec;
            }

            $globalname = get_string('globalcategory', 'enrol_trophy');
            $running = [];
            $balanceupdates = [];
            $balanceinserts = [];
            $ledgerinserts = [];

            foreach ($pending as $grant) {
                $ctype = currency_registry::resolve_key($grant['currencytype'] ?? $grant['rewardtype']);
                $delta = round((float)$grant['credits'], 2);

                if (!isset($running[$ctype])) {
                    $running[$ctype] = isset($balbykey[$ctype]) ? round((float)$balbykey[$ctype]->balance, 2) : 0.0;
                }
                $running[$ctype] = round($running[$ctype] + $delta, 2);

                if (isset($balbykey[$ctype])) {
                    $balanceupdates[(int)$balbykey[$ctype]->id] = $running[$ctype];
                } else if (!isset($balanceinserts[$ctype])) {
                    $balanceinserts[$ctype] = (object)[
                        'userid'       => $userid,
                        'categoryid'   => 0,
                        'currencytype' => $ctype,
                        'balance'      => $running[$ctype],
                        'timemodified' => $now,
                    ];
                } else {
                    $balanceinserts[$ctype]->balance = $running[$ctype];
                }

                $reason = isset($grant['reason']) && $grant['reason'] !== ''
                    ? \core_text::substr((string)$grant['reason'], 0, 255)
                    : null;

                $ledgerinserts[] = (object)[
                    'userid'       => $userid,
                    'categoryid'   => 0,
                    'currencytype' => $ctype,
                    'delta'        => $delta,
                    'balanceafter' => $running[$ctype],
                    'action'       => $action,
                    'component'    => 'enrol_trophy',
                    'referenceid'  => $courseid,
                    'actorid'      => 0,
                    'reason'       => $reason,
                    'timecreated'  => $now,
                ];

                $awarded[] = (object)[
                    'rewardid'     => 0,
                    'ruleid'       => (int)$grant['ruleid'],
                    'cyclekey'     => $grant['cyclekey'],
                    'rewardtype'   => $grant['rewardtype'],
                    'currencytype' => $ctype,
                    'categoryid'   => 0,
                    'categoryname' => $globalname,
                    'amount'       => $delta,
                    'newbalance'   => $running[$ctype],
                ];
            }

            self::batch_update_balances($balanceupdates, $now);
            if (!empty($balanceinserts)) {
                $DB->insert_records('enrol_trophy_balances', array_values($balanceinserts));
            }
            $DB->insert_records('enrol_trophy_ledger', $ledgerinserts);
            if ($haspoints) {
                self::sync_profile_field($userid);
            }

            $inserted = $DB->get_records_select(
                'enrol_trophy_rewards',
                "courseid = :courseid AND userid = :userid AND timecreated = :ts AND ruleid {$rinsql}",
                array_merge($rinparams, ['ts' => $now]),
                'id ASC',
                'id, ruleid, cyclekey, rewardtype'
            );
            $idmap = [];
            foreach ($inserted as $rrec) {
                $idmap[(int)$rrec->ruleid . ':' . $rrec->cyclekey . ':' . $rrec->rewardtype] = (int)$rrec->id;
            }
            foreach ($awarded as $item) {
                $idkey = $item->ruleid . ':' . $item->cyclekey . ':' . $item->rewardtype;
                $item->rewardid = $idmap[$idkey] ?? 0;
            }

            $transaction->allow_commit();
            rank_manager::invalidate_user_cache($userid);
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $ignored) {
                // Transaction may already be rolled back.
            }
            return [];
        } finally {
            $lock->release();
        }

        $coursecontext = context_course::instance($courseid);
        foreach ($awarded as $item) {
            \enrol_trophy\event\reward_awarded::create([
                'context'       => $coursecontext,
                'objectid'      => $item->rewardid,
                'relateduserid' => $userid,
                'other'         => [
                    'currencytype' => $item->currencytype,
                    'categoryid'   => 0,
                    'amount'       => $item->amount,
                    'ruleid'       => $item->ruleid,
                ],
            ])->trigger();
        }

        return $awarded;
    }

    /**
     * Execute a single parameterized SQL CASE update for multiple balance rows (zero N+1).
     *
     * @param array<int, float> $updates Map of enrol_trophy_balances.id => new balance.
     * @param int $now Unix timestamp.
     * @return void
     */
    private static function batch_update_balances(array $updates, int $now): void {
        global $DB;

        if (empty($updates)) {
            return;
        }

        if (count($updates) === 1) {
            $balance = reset($updates);
            $id = key($updates);
            $DB->update_record('enrol_trophy_balances', (object)[
                'id'           => (int)$id,
                'balance'      => $balance,
                'timemodified' => $now,
            ]);
            return;
        }

        $cases = [];
        foreach ($updates as $id => $bal) {
            $cases[] = sprintf('WHEN %d THEN %.2F', (int)$id, max(0.0, round((float)$bal, 2)));
        }
        $casesql = implode(' ', $cases);
        [$insql, $inparams] = $DB->get_in_or_equal(array_keys($updates), SQL_PARAMS_NAMED, 'balid');
        $inparams['now'] = $now;
        $DB->execute(
            "UPDATE {enrol_trophy_balances}
                SET balance = CASE id {$casesql} END,
                    timemodified = :now
              WHERE id {$insql}",
            $inparams
        );
    }
}

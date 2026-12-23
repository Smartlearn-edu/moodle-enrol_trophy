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

namespace enrol_trophy\external;

use context_user;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_trophy\local\ledger_manager;
use enrol_trophy\local\rank_manager;
use moodle_exception;

/**
 * External API to retrieve a learner's Global Trophy wallet, level/XP, and recent ledger.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_wallet extends external_api {
    /**
     * Define parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'userid'      => new external_value(PARAM_INT, 'Target user ID (0 = current user)', VALUE_DEFAULT, 0),
            'ledgerlimit' => new external_value(PARAM_INT, 'Max recent ledger rows', VALUE_DEFAULT, 20),
        ]);
    }

    /**
     * Execute web service.
     *
     * @param int $userid Target user ID.
     * @param int $ledgerlimit Max ledger rows.
     * @return array
     */
    public static function execute(int $userid = 0, int $ledgerlimit = 20): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'userid'      => $userid,
            'ledgerlimit' => $ledgerlimit,
        ]);

        $targetid = ($params['userid'] > 0) ? (int)$params['userid'] : (int)$USER->id;
        if (isguestuser()) {
            throw new moodle_exception('noguestaccess', 'core');
        }

        $context = context_user::instance($targetid);
        self::validate_context($context);
        if ($targetid !== (int)$USER->id) {
            require_capability('moodle/user:viewdetails', $context);
        }

        $wallet = ledger_manager::get_full_wallet($targetid);
        $level = rank_manager::get_user_level($targetid);

        $limit = max(0, min(100, (int)$params['ledgerlimit']));
        $ledgerrows = [];
        if ($limit > 0) {
            $entries = ledger_manager::get_user_ledger($targetid, $limit, 0);
            foreach ($entries as $entry) {
                $ledgerrows[] = [
                    'id'           => (int)$entry->id,
                    'categoryname' => $entry->categoryname,
                    'currencytype' => $entry->currencytype,
                    'delta'        => (float)$entry->delta,
                    'balanceafter' => (float)$entry->balanceafter,
                    'action'       => $entry->action,
                    'reason'       => (string)($entry->reason ?? ''),
                    'timecreated'  => (int)$entry->timecreated,
                ];
            }
        }

        return [
            'userid'           => $targetid,
            'totalpoints'      => (int)$wallet->totalpoints,
            'totaltrophies'    => (int)$wallet->totaltrophies,
            'totalcredithours' => 0.0,
            'level'            => (int)$level->level,
            'leveltitle'       => $level->title,
            'xp'               => (float)$level->xp,
            'levelprogress'    => (int)$level->progresspercent,
            'xpneeded'         => (float)$level->xpneeded,
            'categories'       => [],
            'ledger'           => $ledgerrows,
        ];
    }

    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'userid'           => new external_value(PARAM_INT, 'User ID'),
            'totalpoints'      => new external_value(PARAM_INT, 'Total points'),
            'totaltrophies'    => new external_value(PARAM_INT, 'Total trophies'),
            'totalcredithours' => new external_value(PARAM_FLOAT, 'Reserved compatibility field'),
            'level'            => new external_value(PARAM_INT, 'Current level number'),
            'leveltitle'       => new external_value(PARAM_TEXT, 'Current level title'),
            'xp'               => new external_value(PARAM_FLOAT, 'Total non-depleting XP'),
            'levelprogress'    => new external_value(PARAM_INT, 'Percent progress to next level'),
            'xpneeded'         => new external_value(PARAM_FLOAT, 'XP needed for next level'),
            'categories'       => new external_multiple_structure(new external_single_structure([
                'categoryid'  => new external_value(PARAM_INT, 'Category ID'),
                'name'        => new external_value(PARAM_TEXT, 'Category name'),
                'points'      => new external_value(PARAM_INT, 'Points balance'),
                'credithours' => new external_value(PARAM_FLOAT, 'Reserved compatibility field'),
                'medals'      => new external_multiple_structure(new external_single_structure([
                    'currencytype' => new external_value(PARAM_TEXT, 'Currency key'),
                    'count'        => new external_value(PARAM_INT, 'Count'),
                    'displayname'  => new external_value(PARAM_TEXT, 'Display label'),
                ])),
            ])),
            'ledger'           => new external_multiple_structure(new external_single_structure([
                'id'           => new external_value(PARAM_INT, 'Ledger entry ID'),
                'categoryname' => new external_value(PARAM_TEXT, 'Wallet scope name'),
                'currencytype' => new external_value(PARAM_TEXT, 'Currency key'),
                'delta'        => new external_value(PARAM_FLOAT, 'Delta amount'),
                'balanceafter' => new external_value(PARAM_FLOAT, 'Balance after'),
                'action'       => new external_value(PARAM_TEXT, 'Action key'),
                'reason'       => new external_value(PARAM_TEXT, 'Audit reason'),
                'timecreated'  => new external_value(PARAM_INT, 'Timestamp'),
            ])),
        ]);
    }
}

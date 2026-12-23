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
 * Privacy Subsystem implementation for enrol_trophy.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_trophy\privacy;

use context;
use context_course;
use context_system;
use core_course_category;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use enrol_trophy\local\currency_registry;

/**
 * Privacy Subsystem implementation for enrol_trophy.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Returns metadata about this plugin's privacy practices.
     *
     * @param collection $collection The initialised collection to add items to.
     * @return collection A listing of user data stored through this system.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_subsystem_link(
            'core_userprofile',
            [],
            'privacy:metadata:profilefield'
        );

        $collection->add_database_table(
            'enrol_trophy_balances',
            [
                'userid'       => 'privacy:metadata:enrol_trophy_balances:userid',
                'categoryid'   => 'privacy:metadata:enrol_trophy_balances:categoryid',
                'currencytype' => 'privacy:metadata:enrol_trophy_balances:currencytype',
                'balance'      => 'privacy:metadata:enrol_trophy_balances:balance',
                'timemodified' => 'privacy:metadata:enrol_trophy_balances:timemodified',
            ],
            'privacy:metadata:enrol_trophy_balances'
        );

        $collection->add_database_table(
            'enrol_trophy_rewards',
            [
                'courseid'    => 'privacy:metadata:enrol_trophy_rewards:courseid',
                'userid'      => 'privacy:metadata:enrol_trophy_rewards:userid',
                'categoryid'  => 'privacy:metadata:enrol_trophy_rewards:categoryid',
                'rewardtype'  => 'privacy:metadata:enrol_trophy_rewards:rewardtype',
                'medaltype'   => 'privacy:metadata:enrol_trophy_rewards:medaltype',
                'credits'     => 'privacy:metadata:enrol_trophy_rewards:credits',
                'cyclekey'    => 'privacy:metadata:enrol_trophy_rewards:cyclekey',
                'ruleid'      => 'privacy:metadata:enrol_trophy_rewards:ruleid',
                'timecreated' => 'privacy:metadata:enrol_trophy_rewards:timecreated',
            ],
            'privacy:metadata:enrol_trophy_rewards'
        );

        $collection->add_database_table(
            'enrol_trophy_ledger',
            [
                'userid'       => 'privacy:metadata:enrol_trophy_ledger:userid',
                'categoryid'   => 'privacy:metadata:enrol_trophy_ledger:categoryid',
                'currencytype' => 'privacy:metadata:enrol_trophy_ledger:currencytype',
                'delta'        => 'privacy:metadata:enrol_trophy_ledger:delta',
                'balanceafter' => 'privacy:metadata:enrol_trophy_ledger:balanceafter',
                'action'       => 'privacy:metadata:enrol_trophy_ledger:action',
                'component'    => 'privacy:metadata:enrol_trophy_ledger:component',
                'referenceid'  => 'privacy:metadata:enrol_trophy_ledger:referenceid',
                'actorid'      => 'privacy:metadata:enrol_trophy_ledger:actorid',
                'reason'       => 'privacy:metadata:enrol_trophy_ledger:reason',
                'timecreated'  => 'privacy:metadata:enrol_trophy_ledger:timecreated',
            ],
            'privacy:metadata:enrol_trophy_ledger'
        );

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid The user to search.
     * @return contextlist The contextlist containing the list of contexts used in this plugin.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $balancesql = "SELECT ctx.id
                         FROM {enrol_trophy_balances} b
                         JOIN {context} ctx ON ctx.contextlevel = :systemlevel
                        WHERE b.userid = :userid";
        $contextlist->add_from_sql($balancesql, [
            'systemlevel' => CONTEXT_SYSTEM,
            'userid'      => $userid,
        ]);

        $ledgersql = "SELECT ctx.id
                        FROM {enrol_trophy_ledger} l
                        JOIN {context} ctx ON ctx.contextlevel = :systemlevel
                       WHERE l.userid = :userid";
        $contextlist->add_from_sql($ledgersql, [
            'systemlevel' => CONTEXT_SYSTEM,
            'userid'      => $userid,
        ]);

        $rewardsql = "SELECT ctx.id
                        FROM {enrol_trophy_rewards} r
                        JOIN {context} ctx ON ctx.instanceid = r.courseid AND ctx.contextlevel = :courselevel
                       WHERE r.userid = :userid";
        $contextlist->add_from_sql($rewardsql, [
            'courselevel' => CONTEXT_COURSE,
            'userid'      => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist containing the list of users who have data in this context/plugin combination.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();

        if ($context instanceof context_system) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {enrol_trophy_balances}', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {enrol_trophy_ledger}', []);
        } else if ($context instanceof context_course) {
            $sql = 'SELECT userid FROM {enrol_trophy_rewards} WHERE courseid = :courseid';
            $userlist->add_from_sql('userid', $sql, ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Export all user data for the specified user, in the specified contexts (zero N+1).
     *
     * @param approved_contextlist $contextlist The approved contexts to export information for.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();
        $catmap = core_course_category::make_categories_list();
        $subcontext = [
            get_string('pluginname', 'enrol_trophy'),
        ];

        $systemcontext = null;
        $coursecontexts = [];
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_system) {
                $systemcontext = $context;
            } else if ($context instanceof context_course) {
                $coursecontexts[(int)$context->instanceid] = $context;
            }
        }

        if ($systemcontext !== null) {
            $records = $DB->get_records('enrol_trophy_balances', [
                'userid' => $user->id,
            ], 'categoryid ASC, currencytype ASC');

            if (!empty($records)) {
                $balancesdata = [];
                foreach ($records as $record) {
                    $catname = currency_registry::get_category_name((int)$record->categoryid, $catmap);
                    $curlabel = currency_registry::get_display_name(
                        $record->currencytype,
                        '',
                        (float)$record->balance
                    );
                    $balancesdata[] = (object)[
                        'category'     => $catname,
                        'currencytype' => $record->currencytype,
                        'balance'      => (int)$record->balance,
                        'display'      => $curlabel,
                        'timemodified' => transform::datetime($record->timemodified),
                    ];
                }

                writer::with_context($systemcontext)->export_data(
                    array_merge($subcontext, [get_string('categorybalances', 'enrol_trophy')]),
                    (object)['balances' => $balancesdata]
                );
            }

            $ledger = $DB->get_records('enrol_trophy_ledger', [
                'userid' => $user->id,
            ], 'timecreated DESC, id DESC');

            if (!empty($ledger)) {
                $ledgerdata = [];
                foreach ($ledger as $row) {
                    $ledgerdata[] = (object)[
                        'category'     => currency_registry::get_category_name((int)$row->categoryid, $catmap),
                        'currencytype' => $row->currencytype,
                        'delta'        => (float)$row->delta,
                        'balanceafter' => (float)$row->balanceafter,
                        'action'       => $row->action,
                        'component'    => $row->component,
                        'referenceid'  => (int)$row->referenceid,
                        'actorid'      => (int)$row->actorid,
                        'reason'       => $row->reason ?? '',
                        'timecreated'  => transform::datetime($row->timecreated),
                    ];
                }

                writer::with_context($systemcontext)->export_data(
                    array_merge($subcontext, [get_string('ledger_tab', 'enrol_trophy')]),
                    (object)['ledger' => $ledgerdata]
                );
            }
        }

        if (!empty($coursecontexts)) {
            [$cinsql, $cinparams] = $DB->get_in_or_equal(array_keys($coursecontexts), SQL_PARAMS_NAMED, 'cid');
            $cinparams['userid'] = $user->id;
            $allrewards = $DB->get_records_select(
                'enrol_trophy_rewards',
                "userid = :userid AND courseid $cinsql",
                $cinparams,
                'timecreated DESC'
            );

            $rewardsbycourse = [];
            foreach ($allrewards as $reward) {
                $cid = (int)$reward->courseid;
                $catname = currency_registry::get_category_name((int)$reward->categoryid, $catmap);
                $displayname = currency_registry::get_display_name(
                    $reward->medaltype ?: $reward->rewardtype,
                    '',
                    (float)$reward->credits
                );
                $rewardsbycourse[$cid][] = (object)[
                    'rewardtype'  => $reward->rewardtype,
                    'medaltype'   => $reward->medaltype,
                    'credits'     => (int)$reward->credits,
                    'cyclekey'    => $reward->cyclekey ?? 'once',
                    'ruleid'      => (int)($reward->ruleid ?? 0),
                    'category'    => $catname,
                    'display'     => $displayname,
                    'timecreated' => transform::datetime($reward->timecreated),
                ];
            }

            foreach ($rewardsbycourse as $cid => $rewardsdata) {
                writer::with_context($coursecontexts[$cid])->export_data(
                    array_merge($subcontext, [get_string('rewardhistory', 'enrol_trophy')]),
                    (object)['rewards' => $rewardsdata]
                );
            }
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param context $context The specific context to delete data for.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;

        if ($context instanceof context_system) {
            $DB->delete_records('enrol_trophy_balances');
            $DB->delete_records('enrol_trophy_ledger');
        } else if ($context instanceof context_course) {
            $DB->delete_records('enrol_trophy_rewards', ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Delete all user data for the specified user, in the specified contexts (zero N+1).
     *
     * @param approved_contextlist $contextlist The approved contexts and user information to delete information for.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();
        $deletesystem = false;
        $courseids = [];

        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_system) {
                $deletesystem = true;
            } else if ($context instanceof context_course) {
                $courseids[] = (int)$context->instanceid;
            }
        }

        if ($deletesystem) {
            $DB->delete_records('enrol_trophy_balances', ['userid' => $user->id]);
            $DB->delete_records('enrol_trophy_ledger', ['userid' => $user->id]);
        }

        if (!empty($courseids)) {
            [$cinsql, $cinparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'cid');
            $cinparams['userid'] = $user->id;
            $DB->delete_records_select('enrol_trophy_rewards', "userid = :userid AND courseid $cinsql", $cinparams);
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist The approved context and user information to delete information for.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        $userids = $userlist->get_userids();

        if (empty($userids)) {
            return;
        }

        [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);

        if ($context instanceof context_system) {
            $DB->delete_records_select('enrol_trophy_balances', "userid $insql", $inparams);
            $DB->delete_records_select('enrol_trophy_ledger', "userid $insql", $inparams);
        } else if ($context instanceof context_course) {
            $inparams['courseid'] = $context->instanceid;
            $DB->delete_records_select('enrol_trophy_rewards', "courseid = :courseid AND userid $insql", $inparams);
        }
    }
}

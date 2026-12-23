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

use moodle_url;
use stdClass;

/**
 * Student Discovery Loop & "How to Earn More" Suggestion Engine (Free Community Edition).
 *
 * Powers locked-gate earning suggestions, Ready to Unlock, and Almost There discovery
 * across the Global Wallet with zero N+1 queries.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class discovery_manager {
    /**
     * Suggest visible, uncompleted courses where the learner can earn the missing currency.
     *
     * @param int $userid User ID.
     * @param string $currencytype Missing currency key ('points' or 'trophy').
     * @param int $categoryid Unused in Free Global Wallet.
     * @param int $excludecourseid Course ID to exclude (e.g., current locked course).
     * @param int $limit Max suggestions.
     * @return stdClass[]
     */
    public static function get_how_to_earn_suggestions(
        int $userid,
        string $currencytype,
        int $categoryid = 0,
        int $excludecourseid = 0,
        int $limit = 4
    ): array {
        global $DB, $SITE;

        if ($userid <= 0 || $limit <= 0) {
            return [];
        }

        $currencytype = currency_registry::resolve_key($currencytype);

        $completedids = $DB->get_fieldset_select(
            'course_completions',
            'course',
            'userid = :userid AND timecompleted IS NOT NULL',
            ['userid' => $userid]
        );
        $excluded = array_flip(array_map('intval', $completedids));
        if ($excludecourseid > 0) {
            $excluded[$excludecourseid] = true;
        }
        $excluded[(int)$SITE->id] = true;

        $now = time();
        $candidates = [];

        // 1. Baseline course completion rewards.
        $sqlcourses = "SELECT tc.courseid, tc.givepoints, tc.pointreward, tc.creditreward,
                              tc.givemedal, tc.medalreward,
                              c.fullname
                         FROM {enrol_trophy_courses} tc
                         JOIN {course} c ON c.id = tc.courseid
                        WHERE c.visible = 1
                          AND (c.enddate = 0 OR c.enddate > :now)";
        $courserows = $DB->get_records_sql($sqlcourses, ['now' => $now]);

        foreach ($courserows as $row) {
            $cid = (int)$row->courseid;
            if (isset($excluded[$cid])) {
                continue;
            }
            $amount = 0.0;
            if ($currencytype === 'points') {
                if (!empty($row->givepoints) && (int)$row->pointreward > 0) {
                    $amount = (float)$row->pointreward;
                } else if (!empty($row->creditreward) && (int)$row->creditreward > 0) {
                    $amount = (float)$row->creditreward;
                }
            } else if (!empty($row->givemedal) && (int)$row->medalreward > 0) {
                $amount = (float)$row->medalreward;
            }

            if ($amount > 0) {
                if (!isset($candidates[$cid])) {
                    $candidates[$cid] = (object)[
                        'courseid' => $cid,
                        'fullname' => format_string($row->fullname),
                        'amount'   => 0.0,
                    ];
                }
                $candidates[$cid]->amount += $amount;
            }
        }

        // 2. Per-activity Points rules.
        if ($currencytype === 'points') {
            $sqlrules = "SELECT r.id, r.courseid, r.amount, c.fullname
                           FROM {enrol_trophy_rules} r
                           JOIN {course} c ON c.id = r.courseid
                          WHERE r.enabled = 1
                            AND r.currencytype = :currencytype
                            AND r.amount > 0
                            AND c.visible = 1
                            AND (c.enddate = 0 OR c.enddate > :now)";
            $rulerows = $DB->get_records_sql($sqlrules, ['currencytype' => 'points', 'now' => $now]);

            foreach ($rulerows as $rrow) {
                $cid = (int)$rrow->courseid;
                if (isset($excluded[$cid])) {
                    continue;
                }
                if (!isset($candidates[$cid])) {
                    $candidates[$cid] = (object)[
                        'courseid' => $cid,
                        'fullname' => format_string($rrow->fullname),
                        'amount'   => 0.0,
                    ];
                }
                $candidates[$cid]->amount += (float)$rrow->amount;
            }
        }

        if (empty($candidates)) {
            return [];
        }

        usort($candidates, static fn(stdClass $a, stdClass $b): int => $b->amount <=> $a->amount);
        $candidates = array_slice($candidates, 0, $limit);

        $results = [];
        foreach ($candidates as $cand) {
            $display = currency_registry::get_display_name($currencytype, '', $cand->amount);
            $results[] = (object)[
                'courseid'     => $cand->courseid,
                'fullname'     => $cand->fullname,
                'courseurl'    => (new moodle_url('/course/view.php', ['id' => $cand->courseid]))->out(false),
                'amount'       => round($cand->amount, 2),
                'currencytype' => $currencytype,
                'rewardbadge'  => '+' . strip_tags($display),
            ];
        }
        return $results;
    }

    /**
     * Build Ready to Unlock and Almost There (>= 50%) course catalog for a user (zero N+1).
     *
     * @param int $userid User ID.
     * @return stdClass Object with ->ready and ->almostthere arrays.
     */
    public static function get_discovery_catalog(int $userid): stdClass {
        $data = self::build_user_course_matrix($userid);
        $ready = [];
        $almost = [];

        foreach ($data->items as $item) {
            if ($item->isenrolled || $item->iscompleted) {
                continue;
            }
            if ($item->canenrol) {
                $ready[] = $item;
            } else if ($item->progresspercent >= 50) {
                $almost[] = $item;
            }
        }

        usort($almost, static fn(stdClass $a, stdClass $b): int => $b->progresspercent <=> $a->progresspercent);

        return (object)[
            'ready'       => $ready,
            'almostthere' => $almost,
        ];
    }

    /**
     * Pre-fetch all active trophy-gated courses and compute user eligibility in memory (zero N+1).
     *
     * @param int $userid User ID.
     * @return stdClass
     */
    private static function build_user_course_matrix(int $userid): stdClass {
        global $DB, $SITE;

        if ($userid <= 0) {
            return (object)['items' => []];
        }

        $now = time();
        $sql = "SELECT e.id AS enrolid, e.courseid, e.name AS enrolname,
                       c.fullname, c.shortname, c.category,
                       et.costmode, et.creditrequired, et.medalrequired, et.consumptionmode
                  FROM {enrol} e
                  JOIN {course} c ON c.id = e.courseid
                  JOIN {enrol_trophy} et ON et.instance = e.id
                 WHERE e.enrol = 'trophy'
                   AND e.status = 0
                   AND c.visible = 1
                   AND c.id <> :siteid
                   AND (c.enddate = 0 OR c.enddate > :now)
                   AND (e.enrolstartdate = 0 OR e.enrolstartdate <= :nowstart)
                   AND (e.enrolenddate = 0 OR e.enrolenddate >= :nowend)
              ORDER BY c.sortorder ASC, c.fullname ASC";

        $instances = $DB->get_records_sql($sql, [
            'siteid'   => (int)$SITE->id,
            'now'      => $now,
            'nowstart' => $now,
            'nowend'   => $now,
        ]);

        if (empty($instances)) {
            return (object)['items' => []];
        }

        $enrolledsql = "SELECT DISTINCT e.courseid
                          FROM {user_enrolments} ue
                          JOIN {enrol} e ON e.id = ue.enrolid
                         WHERE ue.userid = :userid AND ue.status = 0 AND e.status = 0";
        $enrolledset = array_flip(array_map('intval', $DB->get_fieldset_sql($enrolledsql, ['userid' => $userid])));

        $completedids = $DB->get_fieldset_select(
            'course_completions',
            'course',
            'userid = :userid AND timecompleted IS NOT NULL',
            ['userid' => $userid]
        );
        $completedset = array_flip(array_map('intval', $completedids));

        $balances = ledger_manager::get_all_available_balances($userid, 0, true);
        $availpts = (int)($balances['points'] ?? 0);
        $availmedal = (int)($balances['trophy'] ?? 0);
        $globalcatlabel = get_string('globalcategory', 'enrol_trophy');

        $items = [];
        $seen = [];
        foreach ($instances as $inst) {
            $cid = (int)$inst->courseid;
            if (isset($seen[$cid])) {
                continue;
            }
            $seen[$cid] = true;

            $costmode = enrol_evaluator::normalize_costmode($inst->costmode);
            $ptscost = (int)$inst->creditrequired;
            $medalcost = (int)$inst->medalrequired;

            if ($costmode === enrol_evaluator::COST_MEDAL) {
                $canenrol = ($availmedal >= $medalcost);
                $progress = ($medalcost > 0) ? (int)min(100, floor(($availmedal / $medalcost) * 100)) : 100;
                $costdisplay = strip_tags(currency_registry::get_display_name('trophy', '', $medalcost));
                $missingtext = !$canenrol
                    ? strip_tags(currency_registry::get_display_name('trophy', '', max(0, $medalcost - $availmedal)))
                    : '';
            } else {
                $canenrol = ($availpts >= $ptscost);
                $progress = ($ptscost > 0) ? (int)min(100, floor(($availpts / $ptscost) * 100)) : 100;
                $costdisplay = strip_tags(currency_registry::get_display_name('points', '', $ptscost));
                $missingtext = !$canenrol
                    ? strip_tags(currency_registry::get_display_name('points', '', max(0, $ptscost - $availpts)))
                    : '';
            }

            $items[] = (object)[
                'courseid'        => $cid,
                'enrolid'         => (int)$inst->enrolid,
                'fullname'        => format_string($inst->fullname),
                'categoryid'      => (int)$inst->category,
                'categoryname'    => $globalcatlabel,
                'enrolurl'        => (new moodle_url('/enrol/index.php', ['id' => $cid]))->out(false),
                'courseurl'       => (new moodle_url('/course/view.php', ['id' => $cid]))->out(false),
                'costdisplay'     => $costdisplay,
                'consumptionmode' => enrol_evaluator::normalize_consumptionmode($inst->consumptionmode ?? null),
                'canenrol'        => $canenrol,
                'isenrolled'      => isset($enrolledset[$cid]),
                'iscompleted'     => isset($completedset[$cid]),
                'progresspercent' => $progress,
                'missingtext'     => $missingtext,
            ];
        }

        return (object)['items' => $items];
    }
}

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

namespace enrol_trophy\output;

use enrol_trophy\local\currency_registry;
use enrol_trophy\local\discovery_manager;
use enrol_trophy\local\ledger_manager;
use enrol_trophy\local\rank_manager;
use html_writer;
use moodle_url;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * Renderable for the student Global Wallet, Discovery, Reward History, and Personal Ledger (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wallet_dashboard implements renderable, templatable {
    /** @var stdClass Target user record. */
    private stdClass $targetuser;

    /** @var bool Whether viewer can trigger completion sync. */
    private bool $cansync;

    /** @var string Active tab ('wallet', 'ready', 'almost', or 'ledger'). */
    private string $tab;

    /** @var int Ledger page index. */
    private int $lpage;

    /** @var int Rows per ledger page. */
    private int $perpage;

    /**
     * Constructor.
     *
     * @param stdClass $targetuser User record.
     * @param bool $cansync Whether user may trigger completion sync.
     * @param string $tab Active tab key.
     * @param int $lpage Ledger page index.
     * @param int $perpage Items per ledger page.
     */
    public function __construct(
        stdClass $targetuser,
        bool $cansync,
        string $tab = 'wallet',
        int $lpage = 0,
        int $perpage = 25
    ) {
        $this->targetuser = $targetuser;
        $this->cansync = $cansync;
        if ($tab === 'rewards') {
            $tab = 'wallet';
        }
        $allowed = ['wallet', 'ready', 'almost', 'ledger'];
        $this->tab = in_array($tab, $allowed, true) ? $tab : 'wallet';
        $this->lpage = max(0, $lpage);
        $this->perpage = max(1, $perpage);
    }

    /**
     * Export data for Mustache template (zero N+1 queries).
     *
     * @param renderer_base $output Renderer.
     * @return stdClass
     */
    public function export_for_template(renderer_base $output): stdClass {
        $targetid = (int)$this->targetuser->id;
        $wallet = ledger_manager::get_full_wallet($targetid);

        $rewards = [];
        $ledgerrows = [];
        $paginghtml = '';
        $dateformat = get_string('strftimedatetimeshort', 'core_langconfig');
        $stringman = get_string_manager();

        if ($this->tab === 'wallet') {
            $history = ledger_manager::get_user_rewards_history($targetid);
            foreach ($history as $item) {
                $courseurl = (new moodle_url('/course/view.php', ['id' => $item->cid]))->out(false);
                if ($item->rewardtype === 'points') {
                    $badge = html_writer::tag(
                        'span',
                        currency_registry::render_icon('points', '1.2rem') . ' +' .
                            (int)$item->credits . ' ' . currency_registry::get_label('points', (float)$item->credits),
                        ['class' => 'badge bg-primary fs-6 d-inline-flex align-items-center gap-1']
                    );
                } else {
                    $medalname = currency_registry::get_display_name(
                        'trophy',
                        '',
                        (int)$item->credits,
                        false
                    );
                    $badge = html_writer::tag(
                        'span',
                        currency_registry::render_icon('trophy', '1.2rem') . ' +' . $medalname,
                        ['class' => 'badge bg-warning text-dark fs-6 d-inline-flex align-items-center gap-1']
                    );
                }

                $rewards[] = [
                    'courseurl'   => $courseurl,
                    'coursename'  => format_string($item->coursename),
                    'rewardbadge' => $badge,
                    'date'        => userdate($item->timecreated, $dateformat),
                ];
            }
        } else if ($this->tab === 'ledger') {
            $totalledger = ledger_manager::count_user_ledger($targetid);
            $entries = ledger_manager::get_user_ledger($targetid, $this->perpage, $this->lpage * $this->perpage);
            foreach ($entries as $entry) {
                $delta = round((float)$entry->delta, 2);
                $ispositive = ($delta > 0.0001);
                $isnegative = ($delta < -0.0001);
                $iszero = (!$ispositive && !$isnegative);

                $formatteddelta = (string)(int)round(abs($delta));
                if ($ispositive) {
                    $deltatext = '+' . $formatteddelta;
                } else if ($isnegative) {
                    $deltatext = '-' . $formatteddelta;
                } else {
                    $deltatext = get_string('badge_hold_short', 'enrol_trophy');
                }

                $baltext = (string)(int)round((float)$entry->balanceafter);
                $actionkey = 'ledger_action_' . $entry->action;
                $actionlabel = $stringman->string_exists($actionkey, 'enrol_trophy')
                    ? get_string($actionkey, 'enrol_trophy')
                    : $entry->action;

                $ckey = currency_registry::resolve_key($entry->currencytype);
                $ledgerrows[] = [
                    'date'         => userdate($entry->timecreated, $dateformat),
                    'actionlabel'  => $actionlabel,
                    'currency'     => currency_registry::render_icon($ckey, '1.1rem') . ' ' .
                        s(currency_registry::get_label($ckey, abs($delta) ?: 2.0)),
                    'ispositive'   => $ispositive,
                    'isnegative'   => $isnegative,
                    'iszero'       => $iszero,
                    'deltatext'    => $deltatext,
                    'balanceafter' => $baltext,
                    'reason'       => $entry->reason ?: '-',
                ];
            }

            $ledgerurl = new moodle_url('/enrol/trophy/wallet.php', [
                'userid' => $targetid,
                'tab'    => 'ledger',
            ]);
            $paginghtml = $output->paging_bar($totalledger, $this->lpage, $this->perpage, $ledgerurl, 'lpage');
        }

        $data = new stdClass();
        $data->cansync = $this->cansync;
        $data->syncactionurl = (new moodle_url('/enrol/trophy/wallet.php'))->out_omit_querystring();
        $data->userid = $targetid;
        $data->sesskey = sesskey();
        $data->synclabel = '🔄 ' . get_string('syncnow_btn', 'enrol_trophy');

        $data->pointsicon = currency_registry::render_icon('points', '2.5rem');
        $data->totalpoints = (int)$wallet->totalpoints;
        $data->totalpointslabel = get_string('totalpoints', 'enrol_trophy');

        $data->trophyicon = currency_registry::render_icon('trophy', '2.5rem');
        $data->totaltrophies = (int)$wallet->totaltrophies;
        $data->totaltrophieslabel = get_string('totaltrophies', 'enrol_trophy');

        $data->rewardstaburl = (new moodle_url('/enrol/trophy/wallet.php', [
            'userid' => $targetid,
            'tab'    => 'wallet',
        ]))->out(false);
        $data->readytaburl = (new moodle_url('/enrol/trophy/wallet.php', [
            'userid' => $targetid,
            'tab'    => 'ready',
        ]))->out(false);
        $data->almosttaburl = (new moodle_url('/enrol/trophy/wallet.php', [
            'userid' => $targetid,
            'tab'    => 'almost',
        ]))->out(false);
        $data->ledgertaburl = (new moodle_url('/enrol/trophy/wallet.php', [
            'userid' => $targetid,
            'tab'    => 'ledger',
        ]))->out(false);

        $data->isrewardstab = ($this->tab === 'wallet');
        $data->isreadytab = ($this->tab === 'ready');
        $data->isalmosttab = ($this->tab === 'almost');
        $data->isledgertab = ($this->tab === 'ledger');

        $data->rewardstablabel = '📜 ' . get_string('rewardhistory', 'enrol_trophy');
        $data->readytablabel = '🚀 ' . get_string('tab_ready_unlock', 'enrol_trophy');
        $data->almosttablabel = '⏳ ' . get_string('tab_almost_there', 'enrol_trophy');
        $data->ledgertablabel = '📒 ' . get_string('ledger_tab', 'enrol_trophy');

        $levelinfo = rank_manager::get_user_level($targetid);
        $data->levelnumber = $levelinfo->level;
        $data->leveltitle = $levelinfo->title;
        $data->levelxp = $levelinfo->xp;
        $data->levelprogress = $levelinfo->progresspercent;
        $data->levelxpneeded = $levelinfo->xpneeded;
        $data->levelismax = $levelinfo->ismaxlevel;

        $catalog = discovery_manager::get_discovery_catalog($targetid);
        $data->readycount = count($catalog->ready);
        $data->almostcount = count($catalog->almostthere);
        $data->hasready = !empty($catalog->ready);
        $data->readycourses = ($this->tab === 'ready') ? $catalog->ready : [];
        $data->hasalmost = !empty($catalog->almostthere);
        $data->almostcourses = ($this->tab === 'almost') ? $catalog->almostthere : [];

        $data->hasrewards = !empty($rewards);
        $data->norewardsnotice = $output->notification(get_string('norewardsyet', 'enrol_trophy'), 'info');
        $data->rewards = $rewards;

        $data->hasledger = !empty($ledgerrows);
        $data->noledgernotice = $output->notification(get_string('ledger_empty', 'enrol_trophy'), 'info');
        $data->ledgerrows = $ledgerrows;
        $data->paginghtml = $paginghtml;

        $data->colcourse = get_string('course');
        $data->colreward = get_string('reward', 'enrol_trophy');
        $data->colearnedon = get_string('earnedon', 'enrol_trophy');

        $data->coldate = get_string('ledger_date', 'enrol_trophy');
        $data->colaction = get_string('ledger_action', 'enrol_trophy');
        $data->colcurrency = get_string('ledger_currency', 'enrol_trophy');
        $data->coldelta = get_string('ledger_delta', 'enrol_trophy');
        $data->colbalanceafter = get_string('ledger_balanceafter', 'enrol_trophy');
        $data->colreason = get_string('ledger_reason', 'enrol_trophy');

        return $data;
    }
}

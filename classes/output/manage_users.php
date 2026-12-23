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
use html_writer;
use moodle_url;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * Renderable for Admin Global Points & Trophy Balance Management (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manage_users implements renderable, templatable {
    /** @var string Search query string. */
    private string $search;

    /** @var int Current page index. */
    private int $page;

    /** @var int Rows per page. */
    private int $perpage;

    /**
     * Constructor.
     *
     * @param string $search User search string.
     * @param int $page Page index.
     * @param int $perpage Rows per page.
     */
    public function __construct(
        string $search = '',
        int $page = 0,
        int $perpage = 30
    ) {
        $this->search = $search;
        $this->page = max(0, $page);
        $this->perpage = max(1, $perpage);
    }

    /**
     * Export data for Mustache rendering (zero N+1 queries).
     *
     * @param renderer_base $output Renderer.
     * @return stdClass
     */
    public function export_for_template(renderer_base $output): stdClass {
        global $DB;

        $data = new stdClass();
        $data->sesskey = sesskey();

        $currencyoptions = [
            'points' => '🪙 ' . get_string('points_label', 'enrol_trophy'),
            'trophy' => '🏆 ' . get_string('medal_trophy', 'enrol_trophy'),
        ];

        $urlparams = $this->search !== '' ? ['search' => $this->search] : [];
        $pageurl = new moodle_url('/enrol/trophy/manage.php', $urlparams);

        $data->searchactionurl = (new moodle_url('/enrol/trophy/manage.php'))->out_omit_querystring();
        $data->search = $this->search;
        $data->searchuserslabel = get_string('searchusers', 'enrol_trophy');
        $data->searchplaceholder = get_string('searchbyname', 'enrol_trophy');
        $data->searchbtnlabel = get_string('search');

        $userfieldsapi = \core_user\fields::for_userpic()->including('email', 'username');
        $fields = $userfieldsapi->get_sql('u', false, '', '', false)->selects;

        if ($this->search !== '') {
            [$searchsql, $searchparams] = users_search_sql($this->search, 'u', true, ['u.username']);
            $sql = "SELECT $fields
                      FROM {user} u
                     WHERE $searchsql
                       AND u.deleted = 0
                       AND u.confirmed = 1
                  ORDER BY u.lastname, u.firstname";
            $countsql = "SELECT COUNT('x') FROM {user} u WHERE $searchsql AND u.deleted = 0 AND u.confirmed = 1";
            $total = (int)$DB->count_records_sql($countsql, $searchparams);
            $users = $DB->get_records_sql($sql, $searchparams, $this->page * $this->perpage, $this->perpage);
        } else {
            $sql = "SELECT $fields
                      FROM {user} u
                     WHERE u.deleted = 0
                       AND u.confirmed = 1
                  ORDER BY u.lastname, u.firstname";
            $total = (int)$DB->count_records_sql(
                "SELECT COUNT('x') FROM {user} u WHERE u.deleted = 0 AND u.confirmed = 1"
            );
            $users = $DB->get_records_sql($sql, [], $this->page * $this->perpage, $this->perpage);
        }

        $data->emptysearchnotice = ($this->search !== '' && empty($users))
            ? $output->notification(get_string('nousersmatching', 'enrol_trophy', $this->search), 'notifymessage')
            : '';

        // Pre-fetch all balances for displayed users in 1 query and aggregate Global totals in memory.
        $totalsbyuser = [];
        $pageuserids = array_keys($users);
        if (!empty($pageuserids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($pageuserids, SQL_PARAMS_NAMED, 'uid');
            $allbalances = $DB->get_records_select(
                'enrol_trophy_balances',
                "userid $insql",
                $inparams,
                'userid ASC, currencytype ASC'
            );
            foreach ($allbalances as $balrec) {
                $uid = (int)$balrec->userid;
                $ckey = currency_registry::resolve_key($balrec->currencytype);
                $totalsbyuser[$uid][$ckey] = ($totalsbyuser[$uid][$ckey] ?? 0) + (int)round((float)$balrec->balance);
            }
        }

        $userrows = [];
        foreach ($users as $user) {
            $uid = (int)$user->id;
            $pts = (int)($totalsbyuser[$uid]['points'] ?? 0);
            $trophies = (int)($totalsbyuser[$uid]['trophy'] ?? 0);

            $badges = [];
            if ($pts > 0) {
                $badges[] = html_writer::tag(
                    'span',
                    currency_registry::get_display_name('points', '', $pts),
                    ['class' => 'badge bg-primary me-1 mb-1']
                );
            }
            if ($trophies > 0) {
                $badges[] = html_writer::tag(
                    'span',
                    currency_registry::get_display_name('trophy', '', $trophies),
                    ['class' => 'badge bg-warning text-dark me-1 mb-1']
                );
            }
            $badgehtml = !empty($badges)
                ? implode(' ', $badges)
                : html_writer::tag('span', '0', ['class' => 'badge bg-secondary text-white']);

            $userrows[] = [
                'userid'    => $uid,
                'userpic'   => $output->user_picture($user, ['size' => 35, 'includefullname' => true]),
                'email'     => $user->email,
                'badgehtml' => $badgehtml,
                'ledgerurl' => (new moodle_url('/enrol/trophy/wallet.php', [
                    'userid' => $uid,
                    'tab'    => 'ledger',
                ]))->out(false),
            ];
        }

        $data->hasusers = !empty($userrows);
        $data->userrows = $userrows;
        $data->updateactionurl = (new moodle_url('/enrol/trophy/manage.php', ['action' => 'update']))->out(false);
        $data->colselect = get_string('select');
        $data->colname = get_string('name');
        $data->colemail = get_string('email');
        $data->colwalletsummary = get_string('walletsummary', 'enrol_trophy');
        $data->colactions = get_string('actions');
        $data->ledgerlinklabel = get_string('ledger_tab', 'enrol_trophy');
        $data->paginghtml = $output->paging_bar($total, $this->page, $this->perpage, $pageurl);

        $creditoperations = [
            'add'      => get_string('add'),
            'subtract' => get_string('subtract', 'enrol_trophy'),
            'set'      => get_string('set', 'enrol_trophy'),
        ];

        $data->currencylabel = get_string('currencytype', 'enrol_trophy');
        $data->currencyselecthtml = html_writer::select($currencyoptions, 'currencytype', 'points', false, [
            'id'    => 'menu-currencytype',
            'class' => 'form-select form-select-sm d-inline-block w-auto me-3',
        ]);
        $data->operationlabel = get_string('operation', 'enrol_trophy');
        $data->operationselecthtml = html_writer::select($creditoperations, 'operation', 'add', false, [
            'id'    => 'menu-operation',
            'class' => 'form-select form-select-sm d-inline-block w-auto me-3',
        ]);
        $data->amountlabel = get_string('amount', 'enrol_trophy');
        $data->reasonlabel = get_string('ledger_reason', 'enrol_trophy');
        $data->reasonplaceholder = get_string('ledger_reason_placeholder', 'enrol_trophy');
        $data->updatelabel = get_string('update');
        $data->selectalllabel = get_string('selectall');
        $data->deselectalllabel = get_string('deselectall');

        // Single-course retroactive completion sync selector.
        $coursesoptions = [];
        $courses = $DB->get_records_select('course', 'id > 1', null, 'fullname ASC', 'id, fullname');
        $syscontext = \context_system::instance();
        foreach ($courses as $c) {
            $coursesoptions[$c->id] = format_string($c->fullname, true, ['context' => $syscontext]);
        }
        $data->hascourses = !empty($coursesoptions);
        $data->synchdr = '⚡ ' . get_string('synccompletions_hdr', 'enrol_trophy');
        $data->syncdesc = get_string('synccompletions_desc', 'enrol_trophy');
        $data->syncactionurl = (new moodle_url('/enrol/trophy/manage.php'))->out_omit_querystring();
        $data->courselabel = get_string('course');
        $data->courseselecthtml = html_writer::select($coursesoptions, 'synccourseid', '', ['' => get_string('choosedots')], [
            'id'       => 'synccourseid',
            'class'    => 'form-select form-select-sm d-inline-block w-auto me-3',
            'required' => 'required',
        ]);
        $data->syncbtnlabel = get_string('synccompletions_btn', 'enrol_trophy');

        return $data;
    }
}

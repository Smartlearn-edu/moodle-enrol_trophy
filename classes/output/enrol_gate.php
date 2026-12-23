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

use enrol_trophy\local\discovery_manager;
use enrol_trophy\local\enrol_evaluator;
use moodle_url;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * Renderable for the student-facing dual-mechanic (Spend vs. Hold) enrolment gate (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrol_gate implements renderable, templatable {
    /** @var stdClass Evaluation payload from enrol_evaluator::evaluate(). */
    private stdClass $eval;

    /** @var string Blocking message (start/end date or max enrolled limit). */
    private string $blockedmessage;

    /** @var bool Whether rendered in standalone index.php list card. */
    private bool $isindex;

    /** @var bool Whether to render the footer link to wallet.php. */
    private bool $showwalletlink;

    /**
     * Constructor.
     *
     * @param stdClass $eval Evaluation object.
     * @param string $blockedmessage Non-empty if enrolment window/capacity blocks enrolment.
     * @param bool $isindex True when displayed in /enrol/trophy/index.php.
     * @param bool $showwalletlink True to show footer wallet link.
     */
    public function __construct(
        stdClass $eval,
        string $blockedmessage = '',
        bool $isindex = false,
        bool $showwalletlink = true
    ) {
        $this->eval = $eval;
        $this->blockedmessage = $blockedmessage;
        $this->isindex = $isindex;
        $this->showwalletlink = $showwalletlink;
    }

    /**
     * Export context data for Mustache rendering.
     *
     * @param renderer_base $output Core/plugin renderer.
     * @return stdClass
     */
    public function export_for_template(renderer_base $output): stdClass {
        $eval = $this->eval;
        $instance = $eval->instance;
        $incatlabel = s(get_string('in_category', 'enrol_trophy', $eval->categoryname));
        $ptslabel = s($eval->ptslabel);
        $ptsraw = $eval->pointscost . ' ' . $eval->ptslabel;
        $pts = s($ptsraw);

        $costhtml = "<strong>{$pts} {$incatlabel}</strong>";
        $balancehtml = "{$eval->availablepoints} {$ptslabel}";
        $canenrol = false;
        $insufficienthtml = '';
        $buttons = [];

        $actionurl = (new moodle_url('/enrol/trophy/enrol.php'))->out_omit_querystring();
        $sesskey = sesskey();

        if ($eval->costmode === enrol_evaluator::COST_MEDAL) {
            $costhtml = "<strong>{$eval->medaldisplay} {$incatlabel}</strong>";
            $balancehtml = $eval->mymedaldisplay;
            if ($eval->canmedal) {
                $canenrol = true;
                $buttons[] = [
                    'actionurl'       => $actionurl,
                    'instanceid'      => (int)$instance->id,
                    'paywith'         => 'medal',
                    'sesskey'         => $sesskey,
                    'label'           => get_string('enrolwithmedal', 'enrol_trophy', strip_tags($eval->medaldisplay)),
                    'btnclass'        => 'btn btn-warning',
                    'costlabel'       => strip_tags($eval->medaldisplay),
                    'consumptionmode' => $eval->medalmode,
                ];
            } else {
                $insufficienthtml = $output->notification(get_string('insufficientmedal', 'enrol_trophy', (object)[
                    'required'  => (string)$eval->medalscost,
                    'name'      => $eval->medaldisplay,
                    'available' => $eval->mymedaldisplay,
                    'category'  => $eval->categoryname,
                ]), 'error');
            }
        } else {
            if ($eval->canpoints) {
                $canenrol = true;
                $buttons[] = [
                    'actionurl'       => $actionurl,
                    'instanceid'      => (int)$instance->id,
                    'paywith'         => 'points',
                    'sesskey'         => $sesskey,
                    'label'           => get_string('enrolwithpoints', 'enrol_trophy', $eval->pointscost),
                    'btnclass'        => 'btn btn-primary',
                    'costlabel'       => $ptsraw,
                    'consumptionmode' => $eval->pointsmode,
                ];
            } else {
                $insufficienthtml = $output->notification(get_string('insufficientpoints', 'enrol_trophy', (object)[
                    'required'  => (string)$eval->pointscost,
                    'available' => (string)$eval->availablepoints,
                    'category'  => $eval->categoryname,
                ]), 'error');
            }
        }

        $ishold = ($eval->effectivemode === enrol_evaluator::MODE_HOLD);
        $isspend = !$ishold;

        $modebadge = $ishold
            ? get_string('badge_hold', 'enrol_trophy')
            : get_string('badge_spend', 'enrol_trophy');
        $modenotice = $ishold
            ? get_string('consumptionnotice_hold', 'enrol_trophy')
            : get_string('consumptionnotice_spend', 'enrol_trophy');

        $data = new stdClass();
        $data->isindex = $this->isindex;
        $data->instancename = format_string($instance->name ?: get_string('pluginname', 'enrol_trophy'));
        $data->hasperiod = !empty($instance->enrolperiod);
        $data->enrolperiodtext = $data->hasperiod
            ? (get_string('enrolperiod', 'enrol_trophy') . ': ' . format_time($instance->enrolperiod))
            : '';
        $data->hasblocked = ($this->blockedmessage !== '');
        $data->blockedmessage = $this->blockedmessage;
        $data->costlabel = get_string('cost', 'enrol_trophy');
        $data->balancelabel = get_string('yourbalance', 'enrol_trophy');
        $data->costhtml = $costhtml;
        $data->balancehtml = $balancehtml;
        $data->ishold = $ishold;
        $data->isspend = $isspend;
        $data->modebadge = $modebadge;
        $data->modenotice = $modenotice;
        $data->canenrol = $canenrol && !$data->hasblocked;
        $data->insufficienthtml = $insufficienthtml;
        $data->buttons = $buttons;
        $data->showwalletlink = $this->showwalletlink;
        $data->walleturl = (new moodle_url('/enrol/trophy/wallet.php'))->out(false);
        $data->walletlabel = '🏆 ' . get_string('viewwallet', 'enrol_trophy');

        $suggestions = [];
        if (!$data->canenrol && !$data->hasblocked && get_config('enrol_trophy', 'enable_how_to_earn') !== '0') {
            $missingcurrency = ($eval->costmode === enrol_evaluator::COST_MEDAL) ? 'trophy' : 'points';
            $suggestions = discovery_manager::get_how_to_earn_suggestions(
                (int)$eval->userid,
                $missingcurrency,
                0,
                (int)$instance->courseid,
                4
            );
        }
        $data->hassuggestions = !empty($suggestions);
        $data->suggestions = $suggestions;
        $data->suggestionsheading = get_string('howtoearn_heading', 'enrol_trophy');

        return $data;
    }
}

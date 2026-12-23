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
 * Evaluates dual-mechanic (spend vs hold) enrolment eligibility for Points and Trophy (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrol_evaluator {
    /** @var string Points only cost mode. */
    public const COST_POINTS = 'points_only';

    /** @var string Trophy only cost mode. */
    public const COST_MEDAL = 'medal_only';

    /** @var string Auto mode: spends Points and holds Trophies as permanent milestones. */
    public const MODE_AUTO = 'auto';

    /** @var string Always deduct currency balance on enrolment. */
    public const MODE_SPEND = 'spend';

    /** @var string Always check balance as non-consumable prerequisite without deducting. */
    public const MODE_HOLD = 'hold';

    /**
     * Normalize enrolment cost mode string to supported Free values.
     *
     * @param string|null $costmode Mode string.
     * @return string Normalized mode ('points_only' or 'medal_only').
     */
    public static function normalize_costmode(?string $costmode): string {
        if ($costmode === 'medal' || $costmode === self::COST_MEDAL) {
            return self::COST_MEDAL;
        }
        return self::COST_POINTS;
    }

    /**
     * Normalize dual-mechanic consumption mode string.
     *
     * @param string|null $mode Raw value from DB or form.
     * @param string $default Default fallback when empty.
     * @return string 'spend', 'hold', or 'auto'.
     */
    public static function normalize_consumptionmode(?string $mode, string $default = self::MODE_SPEND): string {
        if (empty($mode)) {
            return $default;
        }
        if (in_array($mode, [self::MODE_SPEND, self::MODE_HOLD, self::MODE_AUTO], true)) {
            return $mode;
        }
        return $default;
    }

    /**
     * Resolve effective consumption behaviour ('spend' or 'hold') for a currency key.
     *
     * @param string $instancemode Instance setting ('spend', 'hold', or 'auto').
     * @param string $currencytype Currency key ('points' or 'trophy').
     * @return string 'spend' or 'hold'.
     */
    public static function resolve_currency_mode(string $instancemode, string $currencytype): string {
        $normalized = self::normalize_consumptionmode($instancemode);
        if ($normalized === self::MODE_SPEND) {
            return self::MODE_SPEND;
        }
        if ($normalized === self::MODE_HOLD) {
            return self::MODE_HOLD;
        }

        return ($currencytype === 'points') ? self::MODE_SPEND : self::MODE_HOLD;
    }

    /**
     * Evaluate instance costs, Global user balances, eligibility, and effective spend/hold semantics.
     *
     * @param stdClass $instance Enrol instance record.
     * @param stdClass $course Course record.
     * @param int $userid User ID.
     * @param stdClass|null $costrec Optional pre-fetched enrol_trophy record.
     * @param array|null $balancesbycurrency Optional pre-fetched map of currencytype => balance.
     * @return stdClass Evaluation result object.
     */
    public static function evaluate(
        stdClass $instance,
        stdClass $course,
        int $userid,
        ?stdClass $costrec = null,
        ?array $balancesbycurrency = null
    ): stdClass {
        global $DB;

        if ($costrec === null) {
            $costrec = $DB->get_record('enrol_trophy', ['instance' => $instance->id]);
        }

        $categoryname = currency_registry::get_scope_display_name(0);

        $costmode = $costrec ? self::normalize_costmode($costrec->costmode) : self::COST_POINTS;
        $instancemode = $costrec ? self::normalize_consumptionmode($costrec->consumptionmode ?? null) : self::MODE_SPEND;

        $pointscost = $costrec ? (int)$costrec->creditrequired : 10;
        $medalscost = $costrec ? (int)$costrec->medalrequired : 1;
        $medalcurrency = 'trophy';

        if ($balancesbycurrency !== null) {
            $availablepoints = (int)($balancesbycurrency['points'] ?? 0);
            $availablemedals = (int)($balancesbycurrency['trophy'] ?? 0);
        } else {
            $availablepoints = (int)ledger_manager::get_total_balance($userid, 'points');
            $availablemedals = (int)ledger_manager::get_total_balance($userid, 'trophy');
        }

        $pointsmode = self::resolve_currency_mode($instancemode, 'points');
        $medalmode = self::resolve_currency_mode($instancemode, 'trophy');
        $effective = ($costmode === self::COST_MEDAL) ? $medalmode : $pointsmode;

        $eval = new stdClass();
        $eval->userid = $userid;
        $eval->instance = $instance;
        $eval->course = $course;
        $eval->categoryid = 0;
        $eval->categoryname = $categoryname;
        $eval->costmode = $costmode;
        $eval->consumptionmode = $instancemode;
        $eval->effectivemode = $effective;

        $eval->pointscost = $pointscost;
        $eval->medalscost = $medalscost;
        $eval->medaltype = 'trophy';
        $eval->medalcurrency = $medalcurrency;

        $eval->availablepoints = $availablepoints;
        $eval->availablemedals = $availablemedals;

        $eval->pointsmode = $pointsmode;
        $eval->medalmode = $medalmode;

        $eval->canpoints = ($availablepoints >= $pointscost);
        $eval->canmedal = ($availablemedals >= $medalscost);

        $eval->medaldisplay = currency_registry::get_display_name('trophy', '', $medalscost);
        $eval->mymedaldisplay = currency_registry::get_display_name('trophy', '', $availablemedals);
        $eval->ptslabel = currency_registry::get_label('points', (float)$pointscost);

        return $eval;
    }

    /**
     * Build concrete spend/hold operations and user-facing success/error messages.
     *
     * @param stdClass $eval Output from evaluate().
     * @param string $paywith Payment leg ('points' or 'medal').
     * @return array Status payload with 'operations' and 'message', or 'error'.
     */
    public static function build_operations(stdClass $eval, string $paywith = 'points'): array {
        $costmode = $eval->costmode;
        $categoryname = $eval->categoryname;
        $operations = [];
        $successmsg = '';

        if ($costmode === self::COST_MEDAL) {
            if (!$eval->canmedal) {
                return [
                    'status' => false,
                    'error'  => get_string('insufficientmedal', 'enrol_trophy', (object)[
                        'required'  => (string)$eval->medalscost,
                        'name'      => $eval->medaldisplay,
                        'available' => $eval->mymedaldisplay,
                        'category'  => $categoryname,
                    ]),
                ];
            }
            $operations[] = [
                'type'   => 'trophy',
                'amount' => (float)$eval->medalscost,
                'mode'   => $eval->medalmode,
            ];
            $msgkey = ($eval->medalmode === self::MODE_HOLD) ? 'enrolledholdwithmedal' : 'enrolledwithmedal';
            $successmsg = get_string($msgkey, 'enrol_trophy', (object)[
                'medal'    => $eval->medaldisplay,
                'category' => $categoryname,
            ]);
        } else {
            if (!$eval->canpoints) {
                return [
                    'status' => false,
                    'error'  => get_string('insufficientpoints', 'enrol_trophy', (object)[
                        'required'  => (string)$eval->pointscost,
                        'available' => (string)$eval->availablepoints,
                        'category'  => $categoryname,
                    ]),
                ];
            }
            $operations[] = [
                'type'   => 'points',
                'amount' => (float)$eval->pointscost,
                'mode'   => $eval->pointsmode,
            ];
            $msgkey = ($eval->pointsmode === self::MODE_HOLD) ? 'enrolledholdwithpoints' : 'enrolledwithpoints';
            $successmsg = get_string($msgkey, 'enrol_trophy', (object)[
                'points'   => $eval->pointscost,
                'category' => $categoryname,
            ]);
        }

        return [
            'status'          => true,
            'operations'      => $operations,
            'consumptionmode' => $eval->effectivemode,
            'message'         => $successmsg,
        ];
    }
}

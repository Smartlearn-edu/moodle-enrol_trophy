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

use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_trophy\local\discovery_manager;
use moodle_exception;

/**
 * External API to retrieve Ready to Unlock, Almost There, and How to Earn More suggestions.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_unlockable_courses extends external_api {
    /**
     * Define parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'excludecourseid' => new external_value(PARAM_INT, 'Course ID to exclude from suggestions', VALUE_DEFAULT, 0),
            'currencytype'    => new external_value(PARAM_ALPHANUMEXT, 'Missing currency for suggestions', VALUE_DEFAULT, 'points'),
            'categoryid'      => new external_value(PARAM_INT, 'Unused in Free Global Wallet', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Execute web service.
     *
     * @param int $excludecourseid Course ID to exclude.
     * @param string $currencytype Currency key.
     * @param int $categoryid Category ID (forced to Global 0 in Free).
     * @return array
     */
    public static function execute(
        int $excludecourseid = 0,
        string $currencytype = 'points',
        int $categoryid = 0
    ): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'excludecourseid' => $excludecourseid,
            'currencytype'    => $currencytype,
            'categoryid'      => $categoryid,
        ]);

        if (isguestuser()) {
            throw new moodle_exception('noguestaccess', 'core');
        }
        self::validate_context(context_system::instance());

        $catalog = discovery_manager::get_discovery_catalog((int)$USER->id);
        $suggestions = discovery_manager::get_how_to_earn_suggestions(
            (int)$USER->id,
            $params['currencytype'] ?: 'points',
            0,
            (int)$params['excludecourseid'],
            5
        );

        $formatitem = static fn(\stdClass $item): array => [
            'courseid'        => (int)$item->courseid,
            'enrolid'         => (int)$item->enrolid,
            'fullname'        => $item->fullname,
            'categoryid'      => (int)$item->categoryid,
            'categoryname'    => $item->categoryname,
            'costdisplay'     => $item->costdisplay,
            'consumptionmode' => $item->consumptionmode,
            'progresspercent' => (int)$item->progresspercent,
            'missingtext'     => $item->missingtext,
        ];

        $suggestrows = [];
        foreach ($suggestions as $s) {
            $suggestrows[] = [
                'courseid'     => (int)$s->courseid,
                'fullname'     => $s->fullname,
                'amount'       => (float)$s->amount,
                'currencytype' => $s->currencytype,
                'rewardbadge'  => $s->rewardbadge,
            ];
        }

        return [
            'ready'        => array_values(array_map($formatitem, $catalog->ready)),
            'almostthere'  => array_values(array_map($formatitem, $catalog->almostthere)),
            'suggestions'  => $suggestrows,
        ];
    }

    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        $coursestruct = new external_single_structure([
            'courseid'        => new external_value(PARAM_INT, 'Course ID'),
            'enrolid'         => new external_value(PARAM_INT, 'Enrol instance ID'),
            'fullname'        => new external_value(PARAM_TEXT, 'Course fullname'),
            'categoryid'      => new external_value(PARAM_INT, 'Category ID'),
            'categoryname'    => new external_value(PARAM_TEXT, 'Category name'),
            'costdisplay'     => new external_value(PARAM_TEXT, 'Cost summary'),
            'consumptionmode' => new external_value(PARAM_TEXT, 'spend, hold, or auto'),
            'progresspercent' => new external_value(PARAM_INT, 'Progress percentage'),
            'missingtext'     => new external_value(PARAM_TEXT, 'Missing amount text'),
        ]);

        return new external_single_structure([
            'ready'       => new external_multiple_structure($coursestruct),
            'almostthere' => new external_multiple_structure($coursestruct),
            'suggestions' => new external_multiple_structure(new external_single_structure([
                'courseid'     => new external_value(PARAM_INT, 'Course ID'),
                'fullname'     => new external_value(PARAM_TEXT, 'Course fullname'),
                'amount'       => new external_value(PARAM_FLOAT, 'Earnable amount'),
                'currencytype' => new external_value(PARAM_TEXT, 'Currency key'),
                'rewardbadge'  => new external_value(PARAM_TEXT, 'Formatted reward badge'),
            ])),
        ]);
    }
}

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

use context_course;
use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_trophy\local\rank_manager;
use moodle_exception;

/**
 * External API to retrieve Course leaderboard ranks.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_ranks extends external_api {
    /**
     * Define parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'scope'    => new external_value(PARAM_ALPHA, 'Scope: course', VALUE_DEFAULT, 'course'),
            'targetid' => new external_value(PARAM_INT, 'Course ID', VALUE_DEFAULT, 0),
            'cohortid' => new external_value(PARAM_INT, 'Unused in Free', VALUE_DEFAULT, 0),
            'limit'    => new external_value(PARAM_INT, 'Max rows', VALUE_DEFAULT, 50),
        ]);
    }

    /**
     * Execute web service.
     *
     * @param string $scope Ranking scope (course in Free).
     * @param int $targetid Course ID.
     * @param int $cohortid Unused in Free.
     * @param int $limit Max rows.
     * @return array
     */
    public static function execute(
        string $scope = 'course',
        int $targetid = 0,
        int $cohortid = 0,
        int $limit = 50
    ): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'scope'    => $scope,
            'targetid' => $targetid,
            'cohortid' => $cohortid,
            'limit'    => $limit,
        ]);

        if (isguestuser()) {
            throw new moodle_exception('noguestaccess', 'core');
        }

        $tid = (int)$params['targetid'];
        if ($params['scope'] === 'course' && $tid > 0) {
            self::validate_context(context_course::instance($tid));
        } else {
            self::validate_context(context_system::instance());
        }

        if (!rank_manager::is_leaderboard_enabled()) {
            return [
                'enabled' => false,
                'myrank'  => 0,
                'rows'    => [],
            ];
        }

        $max = max(1, min(100, (int)$params['limit']));
        $rows = ($params['scope'] === 'course' && $tid > 0)
            ? rank_manager::get_course_leaderboard($tid, 0, $max)
            : [];

        $myrank = rank_manager::get_user_rank_in_rows($rows, (int)$USER->id);
        $outrows = [];
        foreach ($rows as $row) {
            $outrows[] = [
                'rank'          => (int)$row->rank,
                'userid'        => (int)$row->userid,
                'fullname'      => $row->fullname,
                'xp'            => (float)$row->xp,
                'level'         => (int)$row->level,
                'leveltitle'    => $row->leveltitle,
                'iscurrentuser' => ((int)$row->userid === (int)$USER->id),
            ];
        }

        return [
            'enabled' => true,
            'myrank'  => $myrank ? (int)$myrank->rank : 0,
            'rows'    => $outrows,
        ];
    }

    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'enabled' => new external_value(PARAM_BOOL, 'Whether leaderboards are enabled'),
            'myrank'  => new external_value(PARAM_INT, 'Current user rank (0 if unranked)'),
            'rows'    => new external_multiple_structure(new external_single_structure([
                'rank'          => new external_value(PARAM_INT, 'Rank position'),
                'userid'        => new external_value(PARAM_INT, 'User ID'),
                'fullname'      => new external_value(PARAM_TEXT, 'User fullname'),
                'xp'            => new external_value(PARAM_FLOAT, 'Earned XP'),
                'level'         => new external_value(PARAM_INT, 'Level number'),
                'leveltitle'    => new external_value(PARAM_TEXT, 'Level title'),
                'iscurrentuser' => new external_value(PARAM_BOOL, 'True if current user'),
            ])),
        ]);
    }
}

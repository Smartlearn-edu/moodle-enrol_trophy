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
 * External web service definitions for enrol_trophy.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'enrol_trophy_get_wallet' => [
        'classname'     => 'enrol_trophy\external\get_wallet',
        'description'   => 'Get user Global Trophy wallet totals, level/XP, and recent ledger entries.',
        'type'          => 'read',
        'ajax'          => true,
        'services'      => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
    'enrol_trophy_get_unlockable_courses' => [
        'classname'     => 'enrol_trophy\external\get_unlockable_courses',
        'description'   => 'Get Ready to Unlock, Almost There courses, and How to Earn More suggestions.',
        'type'          => 'read',
        'ajax'          => true,
        'services'      => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
    'enrol_trophy_get_ranks' => [
        'classname'     => 'enrol_trophy\external\get_ranks',
        'description'   => 'Get Course leaderboard rankings.',
        'type'          => 'read',
        'ajax'          => true,
        'services'      => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
    'enrol_trophy_get_enrol_options' => [
        'classname'     => 'enrol_trophy\external\get_enrol_options',
        'description'   => 'Get Trophy enrolment requirements and user eligibility for a course.',
        'type'          => 'read',
        'ajax'          => true,
        'services'      => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
    'enrol_trophy_enrol_self' => [
        'classname'     => 'enrol_trophy\external\enrol_self',
        'description'   => 'Self-enrol the current user into a Trophy-gated course.',
        'type'          => 'write',
        'ajax'          => true,
        'services'      => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
];

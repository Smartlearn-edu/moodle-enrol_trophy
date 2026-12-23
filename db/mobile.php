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
 * Moodle Mobile App (Site Plugins) handler definitions for enrol_trophy.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$addons = [
    'enrol_trophy' => [
        'handlers' => [
            'mainmenuwallet' => [
                'delegate'    => 'CoreMainMenuDelegate',
                'method'      => 'mobile_wallet_view',
                'displaydata' => [
                    'title' => 'mywallet',
                    'icon'  => 'trophy',
                    'class' => '',
                ],
                'priority'    => 700,
            ],
            'courseview' => [
                'delegate'    => 'CoreCourseOptionsDelegate',
                'method'      => 'mobile_course_view',
                'displaydata' => [
                    'title' => 'pluginname',
                    'icon'  => 'trophy',
                    'class' => '',
                ],
                'priority'    => 500,
            ],
        ],
        'lang' => [
            ['pluginname', 'enrol_trophy'],
            ['mywallet', 'enrol_trophy'],
            ['totalpoints', 'enrol_trophy'],
            ['totaltrophies', 'enrol_trophy'],
            ['tab_ready_unlock', 'enrol_trophy'],
            ['tab_almost_there', 'enrol_trophy'],
            ['course_ranks', 'enrol_trophy'],
            ['no_ranks_yet', 'enrol_trophy'],
            ['no_ready_courses', 'enrol_trophy'],
            ['no_almost_courses', 'enrol_trophy'],
            ['preview_and_enrol', 'enrol_trophy'],
            ['cost', 'enrol_trophy'],
            ['yourbalance', 'enrol_trophy'],
        ],
    ],
];

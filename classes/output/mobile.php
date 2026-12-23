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

use enrol_trophy\external\get_enrol_options;
use enrol_trophy\external\get_ranks;
use enrol_trophy\external\get_unlockable_courses;
use enrol_trophy\external\get_wallet;

/**
 * Moodle Mobile App (Site Plugins) output handler for enrol_trophy.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * Render the learner's Mobile Wallet, Level/XP, and Discovery view.
     *
     * @param array $args Site plugin arguments.
     * @return array
     */
    public static function mobile_wallet_view(array $args): array {
        global $OUTPUT;

        $wallet = get_wallet::execute(0, 15);
        $discovery = get_unlockable_courses::execute(0, 'points', 0);

        $data = [
            'totalpoints'      => $wallet['totalpoints'],
            'totaltrophies'    => $wallet['totaltrophies'],
            'totalcredithours' => 0.0,
            'level'            => $wallet['level'],
            'leveltitle'       => $wallet['leveltitle'],
            'xp'               => $wallet['xp'],
            'levelprogress'    => $wallet['levelprogress'],
            'hascategories'    => false,
            'categories'       => [],
            'hasready'         => !empty($discovery['ready']),
            'ready'            => $discovery['ready'],
            'hasalmost'        => !empty($discovery['almostthere']),
            'almostthere'      => $discovery['almostthere'],
        ];

        return [
            'templates' => [
                [
                    'id'   => 'main',
                    'html' => $OUTPUT->render_from_template('enrol_trophy/mobileapp/wallet_view', $data),
                ],
            ],
            'javascript' => '',
            'otherdata'  => [],
        ];
    }

    /**
     * Render the course-level Trophy options & leaderboard inside Moodle Mobile App.
     *
     * @param array $args Site plugin arguments (includes courseid).
     * @return array
     */
    public static function mobile_course_view(array $args): array {
        global $OUTPUT;

        $args = (object)$args;
        $courseid = (int)($args->courseid ?? 0);
        if ($courseid <= 0) {
            return ['templates' => [['id' => 'main', 'html' => '']]];
        }

        $options = get_enrol_options::execute($courseid);
        $ranks = get_ranks::execute('course', $courseid, 0, 20);

        $data = [
            'courseid'           => $courseid,
            'isenrolled'         => $options['isenrolled'],
            'hasoptions'         => !empty($options['options']),
            'options'            => $options['options'],
            'leaderboardenabled' => $ranks['enabled'],
            'hasranks'           => !empty($ranks['rows']),
            'ranks'              => $ranks['rows'],
        ];

        return [
            'templates' => [
                [
                    'id'   => 'main',
                    'html' => $OUTPUT->render_from_template('enrol_trophy/mobileapp/course_view', $data),
                ],
            ],
            'javascript' => '',
            'otherdata'  => [],
        ];
    }
}

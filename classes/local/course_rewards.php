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

/**
 * Public, read-only summary of course completion rewards for external plugins (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_rewards {
    /**
     * Public, read-only summary of what a learner receives on course completion.
     *
     * @param int $courseid Course ID.
     * @return array<int, array{type:string, amount:float, formatted:string, label:string, text:string}>
     */
    public static function get_completion_rewards(int $courseid): array {
        global $DB;

        if ($courseid <= 0) {
            return [];
        }

        try {
            $rec = $DB->get_record('enrol_trophy_courses', ['courseid' => $courseid]);
            if (!$rec) {
                return [];
            }

            $rewards = [];

            // Points (current or legacy creditreward fallback).
            $points = 0;
            if (!empty($rec->givepoints) && (int)($rec->pointreward ?? 0) > 0) {
                $points = (int)$rec->pointreward;
            } else if (!empty($rec->creditreward) && (int)$rec->creditreward > 0) {
                $points = (int)$rec->creditreward;
            }
            if ($points > 0) {
                $label = currency_registry::get_label('points', (float)$points);
                $formatted = (string)$points;
                $rewards[] = [
                    'type'      => 'points',
                    'amount'    => (float)$points,
                    'formatted' => $formatted,
                    'label'     => $label,
                    'text'      => $formatted . ' ' . $label,
                ];
            }

            // Trophy.
            if (!empty($rec->givemedal) && (int)($rec->medalreward ?? 0) > 0) {
                $medals = (int)$rec->medalreward;
                $label = currency_registry::get_label('trophy', (float)$medals);
                $formatted = (string)$medals;
                $rewards[] = [
                    'type'      => 'medal',
                    'amount'    => (float)$medals,
                    'formatted' => $formatted,
                    'label'     => $label,
                    'text'      => $formatted . ' ' . $label,
                ];
            }

            return $rewards;
        } catch (\Throwable $e) {
            debugging('enrol_trophy course_rewards error: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [];
        }
    }
}

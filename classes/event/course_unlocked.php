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

namespace enrol_trophy\event;

/**
 * Event emitted when a user unlocks and self-enrols into a course via spend or hold mechanics.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_unlocked extends \core\event\base {
    /**
     * Initialise the event properties.
     *
     * @return void
     */
    protected function init(): void {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'enrol';
    }

    /**
     * Return localised event name.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('event_course_unlocked', 'enrol_trophy');
    }

    /**
     * Return event description for logs.
     *
     * @return string
     */
    public function get_description(): string {
        $costmode = $this->other['costmode'] ?? 'points_only';
        $mode = $this->other['consumptionmode'] ?? 'spend';
        return "The user with id '{$this->relateduserid}' unlocked the course with id '{$this->courseid}' " .
            "using enrol instance '{$this->objectid}' (costmode '{$costmode}', mode '{$mode}').";
    }

    /**
     * Return URL related to the action.
     *
     * @return \moodle_url
     */
    public function get_url(): \moodle_url {
        return new \moodle_url('/course/view.php', ['id' => $this->courseid]);
    }

    /**
     * Custom validation.
     *
     * @return void
     */
    protected function validate_data(): void {
        parent::validate_data();

        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The \'relateduserid\' must be set.');
        }
    }

    /**
     * Backup/restore mapping for objectid.
     *
     * @return array
     */
    public static function get_objectid_mapping(): array {
        return ['db' => 'enrol', 'restore' => 'enrol'];
    }

    /**
     * Backup/restore mapping for other data.
     *
     * @return bool
     */
    public static function get_other_mapping(): bool {
        return false;
    }
}

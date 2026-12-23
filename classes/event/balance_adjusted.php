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
 * Event emitted when a user's currency balance is adjusted (e.g. via admin management or system adjustment).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class balance_adjusted extends \core\event\base {
    /**
     * Initialise the event properties.
     *
     * @return void
     */
    protected function init(): void {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'enrol_trophy_ledger';
    }

    /**
     * Return localised event name.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('event_balance_adjusted', 'enrol_trophy');
    }

    /**
     * Return event description for logs.
     *
     * @return string
     */
    public function get_description(): string {
        $delta = $this->other['delta'] ?? 0;
        $currency = $this->other['currencytype'] ?? 'points';
        $catid = $this->other['categoryid'] ?? 0;
        return "The user with id '{$this->userid}' adjusted '{$currency}' balance by '{$delta}' " .
            "in category '{$catid}' for the user with id '{$this->relateduserid}' (ledger id '{$this->objectid}').";
    }

    /**
     * Return URL related to the action.
     *
     * @return \moodle_url
     */
    public function get_url(): \moodle_url {
        return new \moodle_url('/enrol/trophy/wallet.php', ['userid' => $this->relateduserid]);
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
        if (!isset($this->other['currencytype'])) {
            throw new \coding_exception('The \'currencytype\' value must be set in other.');
        }
        if (!array_key_exists('delta', $this->other)) {
            throw new \coding_exception('The \'delta\' value must be set in other.');
        }
    }

    /**
     * Backup/restore mapping for objectid.
     *
     * @return array
     */
    public static function get_objectid_mapping(): array {
        return ['db' => 'enrol_trophy_ledger', 'restore' => self::NOT_MAPPED];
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

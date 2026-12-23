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

namespace enrol_trophy;

/**
 * Schema and idempotent database upgrade unit tests (Community Free Edition).
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::xmldb_enrol_trophy_upgrade
 */
final class upgrade_test extends \advanced_testcase {
    /**
     * Verify all 6 Free XMLDB tables exist and xmldb_enrol_trophy_upgrade reconciles idempotently.
     */
    public function test_xmldb_schema_and_idempotent_upgrade(): void {
        global $CFG, $DB;

        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/enrol/trophy/db/upgrade.php');

        $this->resetAfterTest(true);
        $dbman = $DB->get_manager();

        $freetables = [
            'enrol_trophy',
            'enrol_trophy_rewards',
            'enrol_trophy_courses',
            'enrol_trophy_balances',
            'enrol_trophy_ledger',
            'enrol_trophy_rules',
        ];
        foreach ($freetables as $table) {
            $this->assertTrue($dbman->table_exists($table), "Missing Free table: {$table}");
        }

        $this->assertTrue($dbman->field_exists('enrol_trophy', 'consumptionmode'));
        $this->assertTrue($dbman->field_exists('enrol_trophy_rewards', 'cyclekey'));
        $this->assertTrue($dbman->field_exists('enrol_trophy_rewards', 'ruleid'));

        // Simulate missing Free tables prior to 2026121200 and verify upgrade reconciles cleanly.
        $dbman->drop_table(new \xmldb_table('enrol_trophy_ledger'));
        $dbman->drop_table(new \xmldb_table('enrol_trophy_rules'));
        $this->assertFalse($dbman->table_exists('enrol_trophy_ledger'));
        $this->assertFalse($dbman->table_exists('enrol_trophy_rules'));

        set_config('version', 2026112801, 'enrol_trophy');
        $this->assertTrue(xmldb_enrol_trophy_upgrade(2026112801));

        $this->assertTrue($dbman->table_exists('enrol_trophy_ledger'));
        $this->assertTrue($dbman->table_exists('enrol_trophy_rules'));
    }
}

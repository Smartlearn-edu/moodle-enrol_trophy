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

use enrol_trophy\event\balance_adjusted;
use enrol_trophy\local\ledger_manager;

/**
 * Unit tests for Global Wallet ledger_manager.
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_trophy\local\ledger_manager
 */
final class ledger_test extends \advanced_testcase {
    /**
     * Test atomic Global balance adjustment writes to categoryid=0 and records double-entry ledger row.
     */
    public function test_adjust_balance_and_ledger_entry(): void {
        global $DB;

        $this->resetAfterTest(true);
        $this->setAdminUser();

        $user = $this->getDataGenerator()->create_user();

        $sink = $this->redirectEvents();
        $newbal = ledger_manager::adjust_balance(
            (int)$user->id,
            99,
            'points',
            100.0,
            true,
            ledger_manager::ACTION_ADMIN_ADJUST,
            0,
            null,
            'Scholarship bonus'
        );
        $events = $sink->get_events();
        $sink->close();

        $this->assertEquals(100.0, $newbal);
        $this->assertCount(1, $events);
        $this->assertInstanceOf(balance_adjusted::class, $events[0]);
        $this->assertEquals((int)$user->id, (int)$events[0]->relateduserid);

        // Free writes strictly to Global categoryid = 0.
        $this->assertTrue($DB->record_exists('enrol_trophy_balances', [
            'userid'       => $user->id,
            'categoryid'   => 0,
            'currencytype' => 'points',
        ]));
        $this->assertFalse($DB->record_exists('enrol_trophy_balances', [
            'userid'     => $user->id,
            'categoryid' => 99,
        ]));

        $ledger = ledger_manager::get_user_ledger((int)$user->id);
        $this->assertCount(1, $ledger);
        $entry = reset($ledger);
        $this->assertEquals(100.0, (float)$entry->delta);
        $this->assertEquals(100.0, (float)$entry->balanceafter);
        $this->assertEquals('Scholarship bonus', $entry->reason);
        $this->assertEquals(1, ledger_manager::count_user_ledger((int)$user->id));
    }

    /**
     * Test deduct_waterfall cleanly consumes Global and any legacy category balance buckets.
     */
    public function test_deduct_waterfall_across_legacy_buckets(): void {
        global $DB;

        $this->resetAfterTest(true);
        $this->setAdminUser();

        $user = $this->getDataGenerator()->create_user();
        $now = time();

        // Seed a Global bucket and a legacy category bucket directly.
        $DB->insert_record('enrol_trophy_balances', (object)[
            'userid'       => $user->id,
            'categoryid'   => 0,
            'currencytype' => 'points',
            'balance'      => 30.00,
            'timemodified' => $now,
        ]);
        $DB->insert_record('enrol_trophy_balances', (object)[
            'userid'       => $user->id,
            'categoryid'   => 5,
            'currencytype' => 'points',
            'balance'      => 40.00,
            'timemodified' => $now,
        ]);

        $this->assertEquals(70.0, ledger_manager::get_total_balance((int)$user->id, 'points'));

        $breakdown = ledger_manager::deduct_waterfall(
            (int)$user->id,
            0,
            'points',
            55.0,
            ledger_manager::ACTION_ENROL_SPEND,
            10
        );
        $this->assertIsArray($breakdown);
        $this->assertEquals(15.0, ledger_manager::get_total_balance((int)$user->id, 'points'));
    }

    /**
     * Test bulk adjustment and get_full_wallet totals.
     */
    public function test_bulk_adjust_and_wallet_totals(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();

        $u1 = $this->getDataGenerator()->create_user();
        $u2 = $this->getDataGenerator()->create_user();

        $updated = ledger_manager::bulk_adjust_balances(
            [(int)$u1->id, (int)$u2->id],
            0,
            'points',
            75.0,
            true,
            ledger_manager::ACTION_ADMIN_ADJUST,
            null,
            'Batch grant'
        );
        $this->assertEquals(2, $updated);

        ledger_manager::adjust_balance((int)$u1->id, 0, 'trophy', 2.0, true, ledger_manager::ACTION_ADMIN_ADJUST);

        $wallet = ledger_manager::get_full_wallet((int)$u1->id);
        $this->assertEquals(75, $wallet->totalpoints);
        $this->assertEquals(2, $wallet->totaltrophies);
    }
}

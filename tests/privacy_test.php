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

use context_course;
use context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use enrol_trophy\local\ledger_manager;
use enrol_trophy\privacy\provider;

/**
 * Privacy API unit tests for enrol_trophy.
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_trophy\privacy\provider
 */
final class privacy_test extends \core_privacy\tests\provider_testcase {
    /**
     * Test privacy metadata declaration covers strictly Free user data tables.
     */
    public function test_get_metadata(): void {
        $collection = new collection('enrol_trophy');
        $result = provider::get_metadata($collection);
        $items = $result->get_collection();
        $names = array_map(static fn($item): string => $item->get_name(), $items);

        $this->assertContains('core_userprofile', $names);
        $this->assertContains('enrol_trophy_balances', $names);
        $this->assertContains('enrol_trophy_rewards', $names);
        $this->assertContains('enrol_trophy_ledger', $names);
        $this->assertCount(4, $names);
    }

    /**
     * Test context discovery, userlist, data export, and targeted deletions.
     */
    public function test_privacy_lifecycle(): void {
        global $DB;

        $this->resetAfterTest(true);
        $u1 = $this->getDataGenerator()->create_user();
        $u2 = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();

        $syscontext = context_system::instance();
        $coursecontext = context_course::instance($course->id);

        ledger_manager::adjust_balance((int)$u1->id, 0, 'points', 80.0, true, ledger_manager::ACTION_ADMIN_ADJUST, 0, null, 'Test');
        ledger_manager::adjust_balance((int)$u2->id, 0, 'points', 50.0);
        $DB->insert_record('enrol_trophy_rewards', (object)[
            'courseid'    => $course->id,
            'userid'      => $u1->id,
            'categoryid'  => 0,
            'rewardtype'  => 'points',
            'credits'     => 80,
            'timecreated' => time(),
        ]);

        // Context discovery for user 1.
        $ctxlist = provider::get_contexts_for_userid((int)$u1->id);
        $ctxids = array_map('intval', $ctxlist->get_contextids());
        $this->assertContains((int)$syscontext->id, $ctxids);
        $this->assertContains((int)$coursecontext->id, $ctxids);

        // User discovery in contexts.
        $sysusers = new userlist($syscontext, 'enrol_trophy');
        provider::get_users_in_context($sysusers);
        $this->assertContains((int)$u1->id, array_map('intval', $sysusers->get_userids()));

        // Export user 1 data.
        $approved = new approved_contextlist($u1, 'enrol_trophy', [$syscontext->id, $coursecontext->id]);
        provider::export_user_data($approved);
        $exportedledger = writer::with_context($syscontext)->get_data([
            get_string('pluginname', 'enrol_trophy'),
            get_string('ledger_tab', 'enrol_trophy'),
        ]);
        $this->assertNotEmpty($exportedledger->ledger);
        $this->assertEquals(80.0, $exportedledger->ledger[0]->delta);

        // Delete data for user 1 only and keep user 2 intact.
        provider::delete_data_for_user($approved);
        $this->assertEquals(0, $DB->count_records('enrol_trophy_ledger', ['userid' => $u1->id]));
        $this->assertEquals(0, $DB->count_records('enrol_trophy_balances', ['userid' => $u1->id]));
        $this->assertEquals(0, $DB->count_records('enrol_trophy_rewards', ['userid' => $u1->id]));
        $this->assertEquals(1, $DB->count_records('enrol_trophy_ledger', ['userid' => $u2->id]));

        // Delete remaining users via delete_data_for_users and verify full cleanup.
        $approvedusers = new approved_userlist($syscontext, 'enrol_trophy', [(int)$u2->id]);
        provider::delete_data_for_users($approvedusers);
        $this->assertEquals(0, $DB->count_records('enrol_trophy_ledger', ['userid' => $u2->id]));

        // Delete all data in course context.
        $DB->insert_record('enrol_trophy_rewards', (object)[
            'courseid'    => $course->id,
            'userid'      => $u2->id,
            'categoryid'  => 0,
            'rewardtype'  => 'points',
            'credits'     => 10,
            'timecreated' => time(),
        ]);
        provider::delete_data_for_all_users_in_context($coursecontext);
        $this->assertEquals(0, $DB->count_records('enrol_trophy_rewards', ['courseid' => $course->id]));
    }
}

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

use core_external\external_api;
use enrol_trophy\external\enrol_self;
use enrol_trophy\external\get_enrol_options;
use enrol_trophy\external\get_ranks;
use enrol_trophy\external\get_unlockable_courses;
use enrol_trophy\external\get_wallet;
use enrol_trophy\local\ledger_manager;
use enrol_trophy\output\mobile;

/**
 * External Web Service & Moodle Mobile App unit tests.
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_trophy\external\get_wallet
 * @covers     \enrol_trophy\external\get_unlockable_courses
 * @covers     \enrol_trophy\external\get_ranks
 * @covers     \enrol_trophy\external\get_enrol_options
 * @covers     \enrol_trophy\external\enrol_self
 * @covers     \enrol_trophy\output\mobile
 */
final class external_test extends \advanced_testcase {
    /**
     * Test all 5 mobile external APIs (with return validation) and both mobile output handlers.
     */
    public function test_mobile_external_apis_and_views(): void {
        global $DB;

        $this->resetAfterTest(true);
        set_config('enrol_plugins_enabled', 'manual,trophy');

        $gen = $this->getDataGenerator();
        $course1 = $gen->create_course(['visible' => 1]);
        $course2 = $gen->create_course(['visible' => 1]);
        $student = $gen->create_user();
        $gen->enrol_user($student->id, $course1->id, 'student');

        $plugin = enrol_get_plugin('trophy');
        $instid = $plugin->add_instance($course2, [
            'status'          => ENROL_INSTANCE_ENABLED,
            'costmode'        => 'points_only',
            'creditrequired'  => 50,
            'consumptionmode' => 'spend',
            'customint6'      => 1,
            'roleid'          => $DB->get_field('role', 'id', ['shortname' => 'student']),
        ]);

        ledger_manager::adjust_balance(
            (int)$student->id,
            0,
            'points',
            120.0,
            true,
            ledger_manager::ACTION_COURSE_REWARD,
            (int)$course1->id,
            null,
            'Course 1 Reward'
        );

        $this->setUser($student);

        // 1. get_wallet.
        $wallet = external_api::clean_returnvalue(
            get_wallet::execute_returns(),
            get_wallet::execute(0, 10)
        );
        $this->assertEquals(120, $wallet['totalpoints']);
        $this->assertEquals(2, $wallet['level']);
        $this->assertEmpty($wallet['categories']);
        $this->assertNotEmpty($wallet['ledger']);

        // 2. get_unlockable_courses.
        $unlock = external_api::clean_returnvalue(
            get_unlockable_courses::execute_returns(),
            get_unlockable_courses::execute(0, 'points', 0)
        );
        $this->assertCount(1, $unlock['ready']);
        $this->assertEquals((int)$course2->id, $unlock['ready'][0]['courseid']);

        // 3. get_ranks (disabled vs enabled Course leaderboard).
        set_config('enable_leaderboard', 0, 'enrol_trophy');
        $ranksdisabled = external_api::clean_returnvalue(
            get_ranks::execute_returns(),
            get_ranks::execute('course', (int)$course1->id)
        );
        $this->assertFalse($ranksdisabled['enabled']);

        set_config('enable_leaderboard', 1, 'enrol_trophy');
        $ranksenabled = external_api::clean_returnvalue(
            get_ranks::execute_returns(),
            get_ranks::execute('course', (int)$course1->id)
        );
        $this->assertTrue($ranksenabled['enabled']);
        $this->assertEquals(1, $ranksenabled['myrank']);

        // 4. get_enrol_options & enrol_self.
        $opts = external_api::clean_returnvalue(
            get_enrol_options::execute_returns(),
            get_enrol_options::execute((int)$course2->id)
        );
        $this->assertFalse($opts['isenrolled']);
        $this->assertCount(1, $opts['options']);
        $this->assertTrue($opts['options'][0]['canenrol']);

        $enrolres = external_api::clean_returnvalue(
            enrol_self::execute_returns(),
            enrol_self::execute((int)$instid, 'points')
        );
        $this->assertTrue($enrolres['status']);
        $this->assertEquals(70.0, ledger_manager::get_total_balance((int)$student->id, 'points'));

        // 5. Mobile output renderers.
        $walletview = mobile::mobile_wallet_view([]);
        $this->assertNotEmpty($walletview['templates'][0]['html']);

        $courseview = mobile::mobile_course_view(['courseid' => (int)$course1->id]);
        $this->assertNotEmpty($courseview['templates'][0]['html']);
    }
}

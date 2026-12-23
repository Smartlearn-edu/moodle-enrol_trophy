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

use enrol_trophy\local\discovery_manager;
use enrol_trophy\local\ledger_manager;
use enrol_trophy\local\rank_manager;

/**
 * Unit tests for fixed XP Levels, Course Leaderboard, and Student Discovery.
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_trophy\local\rank_manager
 * @covers     \enrol_trophy\local\discovery_manager
 */
final class ranks_discovery_test extends \advanced_testcase {
    /**
     * Test non-depleting XP levels and course-level leaderboard ordering.
     */
    public function test_levels_and_course_leaderboard(): void {
        $this->resetAfterTest(true);

        $gen = $this->getDataGenerator();
        $course1 = $gen->create_course();
        $course2 = $gen->create_course();

        $u1 = $gen->create_user();
        $u2 = $gen->create_user();
        $gen->enrol_user($u1->id, $course1->id, 'student');
        $gen->enrol_user($u2->id, $course1->id, 'student');

        ledger_manager::adjust_balance(
            (int)$u1->id,
            0,
            'points',
            150.0,
            true,
            ledger_manager::ACTION_COURSE_REWARD,
            (int)$course1->id
        );
        // Spending points does not reduce XP.
        ledger_manager::adjust_balance(
            (int)$u1->id,
            0,
            'points',
            -100.0,
            true,
            ledger_manager::ACTION_ENROL_SPEND,
            (int)$course2->id
        );
        ledger_manager::adjust_balance(
            (int)$u2->id,
            0,
            'points',
            80.0,
            true,
            ledger_manager::ACTION_ACTIVITY_REWARD,
            (int)$course1->id
        );

        $lvl1 = rank_manager::get_user_level((int)$u1->id);
        $this->assertEquals(2, $lvl1->level);
        $this->assertSame('Apprentice', $lvl1->title);
        $this->assertEquals(150.0, $lvl1->xp);

        $rows = rank_manager::get_course_leaderboard((int)$course1->id, 0, 20);
        $this->assertCount(2, $rows);
        $this->assertEquals((int)$u1->id, (int)$rows[0]->userid);
        $this->assertEquals(1, (int)$rows[0]->rank);
        $this->assertEquals((int)$u2->id, (int)$rows[1]->userid);
        $this->assertEquals(2, (int)$rows[1]->rank);

        $myrank = rank_manager::get_user_rank_in_rows($rows, (int)$u2->id);
        $this->assertNotNull($myrank);
        $this->assertEquals(2, (int)$myrank->rank);
    }

    /**
     * Test discovery catalog (Ready to Unlock / Almost There) and How to Earn More suggestions.
     */
    public function test_discovery_catalog_and_suggestions(): void {
        global $DB;

        $this->resetAfterTest(true);

        $gen = $this->getDataGenerator();
        $student = $gen->create_user();
        $course1 = $gen->create_course(['visible' => 1]);
        $course2 = $gen->create_course(['visible' => 1]);
        $course3 = $gen->create_course(['visible' => 1]);

        $plugin = enrol_get_plugin('trophy');
        $plugin->add_instance($course1, [
            'status'          => ENROL_INSTANCE_ENABLED,
            'costmode'        => 'points_only',
            'creditrequired'  => 60,
            'consumptionmode' => 'spend',
            'customint6'      => 1,
        ]);
        $plugin->add_instance($course2, [
            'status'          => ENROL_INSTANCE_ENABLED,
            'costmode'        => 'points_only',
            'creditrequired'  => 100,
            'consumptionmode' => 'spend',
            'customint6'      => 1,
        ]);

        // Reward source course.
        $DB->insert_record('enrol_trophy_courses', (object)[
            'courseid'    => $course3->id,
            'givepoints'  => 1,
            'pointreward' => 45,
        ]);

        ledger_manager::adjust_balance((int)$student->id, 0, 'points', 70.0);

        $catalog = discovery_manager::get_discovery_catalog((int)$student->id);
        $this->assertCount(1, $catalog->ready);
        $this->assertEquals((int)$course1->id, (int)$catalog->ready[0]->courseid);
        $this->assertCount(1, $catalog->almostthere);
        $this->assertEquals((int)$course2->id, (int)$catalog->almostthere[0]->courseid);

        $suggestions = discovery_manager::get_how_to_earn_suggestions((int)$student->id, 'points', 0, (int)$course2->id, 5);
        $this->assertCount(1, $suggestions);
        $this->assertEquals((int)$course3->id, (int)$suggestions[0]->courseid);
    }
}

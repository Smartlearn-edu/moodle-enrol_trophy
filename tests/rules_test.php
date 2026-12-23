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

use enrol_trophy\local\ledger_manager;
use enrol_trophy\local\rule_engine;

/**
 * Unit tests for inline activity Points rule_engine.
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_trophy\local\rule_engine
 */
final class rules_test extends \advanced_testcase {
    /**
     * Test creating, updating, and removing an inline course-module Points rule.
     */
    public function test_sync_coursemodule_rule_lifecycle(): void {
        $this->resetAfterTest(true);

        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);

        rule_engine::sync_coursemodule_rule((int)$course->id, (int)$page->cmid, 'page', 'Intro Page', 25, 'points', 0, true);
        $rule = rule_engine::get_cm_rule((int)$course->id, (int)$page->cmid);
        $this->assertNotEmpty($rule);
        $this->assertEquals(25.0, (float)$rule->amount);
        $this->assertSame('points', $rule->currencytype);
        $this->assertEquals(0, (int)$rule->categoryid);
        $cfg = rule_engine::decode_config($rule->configjson);
        $this->assertEquals(1, (int)$cfg['requirepass']);

        // Update amount and clear requirepass.
        rule_engine::sync_coursemodule_rule((int)$course->id, (int)$page->cmid, 'page', 'Intro Page', 40, 'points', 0, false);
        $updated = rule_engine::get_cm_rule((int)$course->id, (int)$page->cmid);
        $this->assertEquals(40.0, (float)$updated->amount);
        $this->assertEquals(0, (int)rule_engine::decode_config($updated->configjson)['requirepass']);

        // Setting amount to 0 removes the rule.
        rule_engine::sync_coursemodule_rule((int)$course->id, (int)$page->cmid, 'page', 'Intro Page', 0);
        $this->assertFalse(rule_engine::get_cm_rule((int)$course->id, (int)$page->cmid));
    }

    /**
     * Test activity evaluation enforces requirepass and grants once per user/module.
     */
    public function test_evaluate_activity_completion_requirepass(): void {
        $this->resetAfterTest(true);

        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);

        rule_engine::sync_coursemodule_rule((int)$course->id, (int)$quiz->cmid, 'quiz', 'Final Quiz', 50, 'points', 0, true);

        // Completion state 1 (complete, not pass) should not award when requirepass = true.
        $res1 = rule_engine::evaluate_activity_completion((int)$course->id, (int)$student->id, (int)$quiz->cmid, 1);
        $this->assertEmpty($res1);
        $this->assertEquals(0.0, ledger_manager::get_total_balance((int)$student->id, 'points'));

        // Completion state 2 (complete + pass) awards 50 Points once.
        $res2 = rule_engine::evaluate_activity_completion((int)$course->id, (int)$student->id, (int)$quiz->cmid, 2);
        $this->assertCount(1, $res2);
        $this->assertEquals(50.0, ledger_manager::get_total_balance((int)$student->id, 'points'));

        // Duplicate pass trigger does not grant again.
        $res3 = rule_engine::evaluate_activity_completion((int)$course->id, (int)$student->id, (int)$quiz->cmid, 2);
        $this->assertEmpty($res3);
        $this->assertEquals(50.0, ledger_manager::get_total_balance((int)$student->id, 'points'));
    }
}

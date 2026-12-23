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
use context_module;
use core\event\course_completed;
use core\event\course_module_completion_updated;
use enrol_trophy\event\reward_awarded;
use enrol_trophy\local\ledger_manager;
use enrol_trophy\local\rule_engine;

/**
 * Unit tests for course completion & activity completion observers (Global Wallet).
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_trophy\observer
 */
final class observer_test extends \advanced_testcase {
    /**
     * Test course completion grants Points + Trophy into Global Wallet once and sends 1 digest message.
     */
    public function test_course_completed_rewards_and_idempotency(): void {
        global $DB;

        $this->resetAfterTest(true);
        set_config('enrol_plugins_enabled', 'manual,trophy');
        set_config('noemailever', 0);

        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $context = context_course::instance($course->id);

        $DB->insert_record('enrol_trophy_courses', (object)[
            'courseid'        => $course->id,
            'givepoints'      => 1,
            'pointreward'     => 35,
            'pointcategoryid' => 0,
            'givemedal'       => 1,
            'medalreward'     => 2,
            'medalcategoryid' => 0,
            'medaltype'       => 'trophy',
        ]);

        $evsink = $this->redirectEvents();
        $msgsink = $this->redirectMessages();

        $event = course_completed::create([
            'objectid'      => $course->id,
            'relateduserid' => $student->id,
            'context'       => $context,
            'courseid'      => $course->id,
            'other'         => ['relateduserid' => $student->id],
        ]);
        observer::course_completed($event);

        $events = $evsink->get_events();
        $messages = $msgsink->get_messages();
        $evsink->close();
        $msgsink->close();

        $this->assertEquals(35.0, ledger_manager::get_total_balance((int)$student->id, 'points'));
        $this->assertEquals(2.0, ledger_manager::get_total_balance((int)$student->id, 'trophy'));
        $this->assertEquals(2, $DB->count_records('enrol_trophy_ledger', [
            'userid' => $student->id,
            'action' => ledger_manager::ACTION_COURSE_REWARD,
        ]));

        $rewardevents = array_filter($events, static fn($e): bool => $e instanceof reward_awarded);
        $this->assertCount(2, $rewardevents);
        $this->assertCount(1, $messages);

        // Second completion event must not double-grant.
        observer::course_completed($event);
        $this->assertEquals(35.0, ledger_manager::get_total_balance((int)$student->id, 'points'));
        $this->assertEquals(2.0, ledger_manager::get_total_balance((int)$student->id, 'trophy'));
    }

    /**
     * Test activity completion event triggers inline activity Points rule once.
     */
    public function test_course_module_completion_observer_grants_activity_points(): void {
        global $DB;

        $this->resetAfterTest(true);

        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $cm = get_coursemodule_from_instance('page', $page->id, $course->id, false, MUST_EXIST);

        rule_engine::sync_coursemodule_rule((int)$course->id, (int)$cm->id, 'page', 'Lesson 1', 15);

        $cmc = (object)[
            'coursemoduleid'  => $cm->id,
            'userid'          => $student->id,
            'completionstate' => 1,
            'timemodified'    => time(),
        ];
        $cmcid = $DB->insert_record('course_modules_completion', $cmc);

        $event = course_module_completion_updated::create([
            'objectid'      => $cmcid,
            'context'       => context_module::instance($cm->id),
            'relateduserid' => $student->id,
            'courseid'      => $course->id,
            'other'         => ['relateduserid' => $student->id, 'completionstate' => 1],
        ]);
        observer::course_module_completion_updated($event);

        $this->assertEquals(15.0, ledger_manager::get_total_balance((int)$student->id, 'points'));

        // Re-firing completion must remain idempotent.
        observer::course_module_completion_updated($event);
        $this->assertEquals(15.0, ledger_manager::get_total_balance((int)$student->id, 'points'));
    }
}

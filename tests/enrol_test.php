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
use enrol_trophy\event\course_unlocked;
use enrol_trophy\local\enrol_evaluator;
use enrol_trophy\local\ledger_manager;

/**
 * Unit tests for enrol_trophy_plugin enrolment lifecycle and spend/hold mechanics.
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_trophy_plugin
 * @covers     \enrol_trophy\local\enrol_evaluator
 */
final class enrol_test extends \advanced_testcase {
    /**
     * Test evaluator normalizes Free cost and consumption modes cleanly.
     */
    public function test_evaluator_normalizers(): void {
        $this->assertSame(enrol_evaluator::COST_POINTS, enrol_evaluator::normalize_costmode('points'));
        $this->assertSame(enrol_evaluator::COST_POINTS, enrol_evaluator::normalize_costmode('points_only'));
        $this->assertSame(enrol_evaluator::COST_MEDAL, enrol_evaluator::normalize_costmode('medal'));
        $this->assertSame(enrol_evaluator::COST_MEDAL, enrol_evaluator::normalize_costmode('medal_only'));
        $this->assertSame(enrol_evaluator::COST_POINTS, enrol_evaluator::normalize_costmode('unknown'));

        $this->assertSame(enrol_evaluator::MODE_SPEND, enrol_evaluator::normalize_consumptionmode('spend'));
        $this->assertSame(enrol_evaluator::MODE_HOLD, enrol_evaluator::normalize_consumptionmode('hold'));
        $this->assertSame(enrol_evaluator::MODE_AUTO, enrol_evaluator::normalize_consumptionmode('auto'));
        $this->assertSame(enrol_evaluator::MODE_SPEND, enrol_evaluator::normalize_consumptionmode('invalid'));
    }

    /**
     * Test spend mode enrolment deducts Global Points and dispatches course_unlocked event.
     */
    public function test_enrol_self_spend_points(): void {
        global $DB;

        $this->resetAfterTest(true);
        set_config('enrol_plugins_enabled', 'manual,trophy');

        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $context = context_course::instance($course->id);
        $plugin = enrol_get_plugin('trophy');

        $instanceid = $plugin->add_instance($course, [
            'status'          => ENROL_INSTANCE_ENABLED,
            'costmode'        => enrol_evaluator::COST_POINTS,
            'creditrequired'  => 20,
            'consumptionmode' => enrol_evaluator::MODE_SPEND,
            'customint6'      => 1,
        ]);
        $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);

        ledger_manager::adjust_balance((int)$student->id, 0, 'points', 50.0);
        $this->setUser($student);

        $sink = $this->redirectEvents();
        $res = $plugin->enrol_self($instance);
        $events = $sink->get_events();
        $sink->close();

        $this->assertTrue($res['status']);
        $this->assertTrue(is_enrolled($context, $student, '', true));
        $this->assertEquals(30.0, ledger_manager::get_total_balance((int)$student->id, 'points'));

        $unlocked = array_values(array_filter($events, static fn($e): bool => $e instanceof course_unlocked));
        $this->assertCount(1, $unlocked);
        $this->assertSame('spend', $unlocked[0]->other['consumptionmode']);
    }

    /**
     * Test hold mode verifies Points balance without deducting and rejects insufficient funds.
     */
    public function test_enrol_self_hold_points(): void {
        global $DB;

        $this->resetAfterTest(true);
        set_config('enrol_plugins_enabled', 'manual,trophy');

        $student = $this->getDataGenerator()->create_user();
        $poorstudent = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $context = context_course::instance($course->id);
        $plugin = enrol_get_plugin('trophy');

        $instanceid = $plugin->add_instance($course, [
            'status'          => ENROL_INSTANCE_ENABLED,
            'costmode'        => enrol_evaluator::COST_POINTS,
            'creditrequired'  => 20,
            'consumptionmode' => enrol_evaluator::MODE_HOLD,
            'customint6'      => 1,
        ]);
        $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);

        ledger_manager::adjust_balance((int)$poorstudent->id, 0, 'points', 10.0);
        $this->setUser($poorstudent);
        $failres = $plugin->enrol_self($instance);
        $this->assertFalse($failres['status']);
        $this->assertFalse(is_enrolled($context, $poorstudent, '', true));

        ledger_manager::adjust_balance((int)$student->id, 0, 'points', 50.0);
        $this->setUser($student);
        $res = $plugin->enrol_self($instance);

        $this->assertTrue($res['status']);
        $this->assertTrue(is_enrolled($context, $student, '', true));
        $this->assertEquals(50.0, ledger_manager::get_total_balance((int)$student->id, 'points'));
        $this->assertTrue($DB->record_exists('enrol_trophy_ledger', [
            'userid' => $student->id,
            'action' => ledger_manager::ACTION_ENROL_HOLD_UNLOCK,
        ]));
    }

    /**
     * Test auto mode holds Trophies without deducting them when gated by medal_only.
     */
    public function test_enrol_self_auto_trophy_hold(): void {
        global $DB;

        $this->resetAfterTest(true);
        set_config('enrol_plugins_enabled', 'manual,trophy');

        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $context = context_course::instance($course->id);
        $plugin = enrol_get_plugin('trophy');

        $instanceid = $plugin->add_instance($course, [
            'status'          => ENROL_INSTANCE_ENABLED,
            'costmode'        => enrol_evaluator::COST_MEDAL,
            'medalrequired'   => 2,
            'consumptionmode' => enrol_evaluator::MODE_AUTO,
            'customint6'      => 1,
        ]);
        $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);

        ledger_manager::adjust_balance((int)$student->id, 0, 'trophy', 3.0);
        $this->setUser($student);

        $data = (object)['paywith' => 'medal'];
        $res = $plugin->enrol_self($instance, $data);

        $this->assertTrue($res['status']);
        $this->assertTrue(is_enrolled($context, $student, '', true));
        $this->assertEquals(3.0, ledger_manager::get_total_balance((int)$student->id, 'trophy'));
    }
}

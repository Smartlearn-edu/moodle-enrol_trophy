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

namespace enrol_trophy\local;

/**
 * Unit tests for course_rewards public summary API.
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_trophy\local\course_rewards
 */
final class course_rewards_test extends \advanced_testcase {
    /**
     * Course with no enrol_trophy_courses record returns empty array.
     */
    public function test_no_record_returns_empty(): void {
        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course();

        $this->assertSame([], course_rewards::get_completion_rewards((int)$course->id));
        $this->assertSame([], course_rewards::get_completion_rewards(0));
    }

    /**
     * Course with Points and Trophy enabled returns both items in order.
     */
    public function test_points_and_trophy_enabled(): void {
        global $DB;

        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course();

        $DB->insert_record('enrol_trophy_courses', (object)[
            'courseid'        => $course->id,
            'givepoints'      => 1,
            'pointreward'     => 25,
            'pointcategoryid' => 0,
            'givemedal'       => 1,
            'medalreward'     => 1,
            'medalcategoryid' => 0,
            'medaltype'       => 'trophy',
        ]);

        $rewards = course_rewards::get_completion_rewards((int)$course->id);
        $this->assertCount(2, $rewards);

        $this->assertSame('points', $rewards[0]['type']);
        $this->assertSame(25.0, $rewards[0]['amount']);
        $this->assertSame('25', $rewards[0]['formatted']);
        $this->assertSame('25 ' . currency_registry::get_label('points', 25.0), $rewards[0]['text']);

        $this->assertSame('medal', $rewards[1]['type']);
        $this->assertSame(1.0, $rewards[1]['amount']);
        $this->assertSame('1', $rewards[1]['formatted']);
        $this->assertSame('1 ' . currency_registry::get_label('trophy', 1.0), $rewards[1]['text']);
    }

    /**
     * Disabled flags or zero amounts are excluded even if numeric fields are non-zero.
     */
    public function test_disabled_flags_excluded(): void {
        global $DB;

        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course();

        $DB->insert_record('enrol_trophy_courses', (object)[
            'courseid'    => $course->id,
            'givepoints'  => 0,
            'pointreward' => 50,
            'givemedal'   => 1,
            'medalreward' => 0,
            'medaltype'   => 'trophy',
        ]);

        $this->assertSame([], course_rewards::get_completion_rewards((int)$course->id));
    }

    /**
     * Legacy creditreward field is returned when givepoints is off.
     */
    public function test_legacy_creditreward_fallback(): void {
        global $DB;

        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course();

        $DB->insert_record('enrol_trophy_courses', (object)[
            'courseid'     => $course->id,
            'givepoints'   => 0,
            'pointreward'  => 0,
            'creditreward' => 40,
        ]);

        $rewards = course_rewards::get_completion_rewards((int)$course->id);
        $this->assertCount(1, $rewards);
        $this->assertSame('points', $rewards[0]['type']);
        $this->assertSame(40.0, $rewards[0]['amount']);
        $this->assertSame('40', $rewards[0]['formatted']);
    }
}

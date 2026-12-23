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
use enrol_trophy\local\rule_engine;

/**
 * Unit tests for course backup and restore of enrol_trophy settings, rewards, and activity rules.
 *
 * @package    enrol_trophy
 * @category   test
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_enrol_trophy_plugin
 * @covers     \restore_enrol_trophy_plugin
 * @covers     \enrol_trophy_plugin::restore_instance
 */
final class backup_restore_test extends \advanced_testcase {
    /**
     * Test full course backup and restore roundtrip preserves enrol instance, rewards, and cmid-mapped rules.
     */
    public function test_backup_and_restore_course(): void {
        global $CFG, $DB, $USER;

        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $this->resetAfterTest(true);
        $this->setAdminUser();
        set_config('enrol_plugins_enabled', 'manual,trophy');

        $CFG->backup_file_logger_level = \backup::LOG_NONE;

        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $plugin = enrol_get_plugin('trophy');

        $instanceid = $plugin->add_instance($course, [
            'status'          => ENROL_INSTANCE_ENABLED,
            'name'            => 'Points Gate',
            'costmode'        => 'points_only',
            'creditrequired'  => 65,
            'medalrequired'   => 0,
            'consumptionmode' => 'spend',
            'customint6'      => 1,
        ]);
        $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
        $plugin->enrol_user($instance, $student->id, $instance->roleid);

        $DB->insert_record('enrol_trophy_courses', (object)[
            'courseid'        => $course->id,
            'givepoints'      => 1,
            'pointreward'     => 40,
            'pointcategoryid' => 0,
            'givemedal'       => 1,
            'medalreward'     => 1,
            'medalcategoryid' => 0,
            'medaltype'       => 'trophy',
        ]);

        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        rule_engine::sync_coursemodule_rule((int)$course->id, (int)$page->cmid, 'page', 'Page Bonus', 15, 'points', 0, true);

        // Perform full backup.
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $results = $bc->get_results();
        $file = $results['backup_destination'];
        $bc->destroy();

        $packer = get_file_packer('application/vnd.moodle.backup');
        $backuptemp = make_backup_temp_directory($backupid);
        $file->extract_to_pathname($packer, $backuptemp);

        // Restore into a brand-new course.
        $newcourseid = \restore_dbops::create_new_course('Restored Course', 'RC1', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restoredenrol = $DB->get_record('enrol', ['courseid' => $newcourseid, 'enrol' => 'trophy'], '*', MUST_EXIST);
        $restoredcost = $DB->get_record('enrol_trophy', ['instance' => $restoredenrol->id], '*', MUST_EXIST);
        $this->assertSame('points_only', $restoredcost->costmode);
        $this->assertEquals(65, (int)$restoredcost->creditrequired);
        $this->assertSame('spend', $restoredcost->consumptionmode);

        $restoredreward = $DB->get_record('enrol_trophy_courses', ['courseid' => $newcourseid], '*', MUST_EXIST);
        $this->assertEquals(40, (int)$restoredreward->pointreward);
        $this->assertEquals(0, (int)$restoredreward->pointcategoryid);
        $this->assertEquals(1, (int)$restoredreward->medalreward);
        $this->assertSame('trophy', $restoredreward->medaltype);

        $newcontext = context_course::instance($newcourseid);
        $this->assertTrue(is_enrolled($newcontext, $student));

        $restoredrules = array_values($DB->get_records('enrol_trophy_rules', ['courseid' => $newcourseid], 'id ASC'));
        $this->assertCount(1, $restoredrules);
        $restoredpages = array_values(get_fast_modinfo($newcourseid)->get_instances_of('page'));
        $this->assertCount(1, $restoredpages);
        $this->assertEquals((int)$restoredpages[0]->id, (int)$restoredrules[0]->cmid);
        $this->assertEquals(15.0, (float)$restoredrules[0]->amount);
    }
}

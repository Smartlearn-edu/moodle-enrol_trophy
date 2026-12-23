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

/**
 * Course hook callbacks for trophy enrolment plugin (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_trophy;

use context_course;
use context_system;
use core_course\hook\after_form_definition;
use core_course\hook\after_form_definition_after_data;
use core_course\hook\after_form_submission;
use core_course\hook\before_course_deleted;
use stdClass;

/**
 * Course hook callbacks class.
 */
class course_hook_callbacks {
    /**
     * Extends the course edit form definition to add completion reward settings.
     *
     * @param after_form_definition $hook
     * @return void
     */
    public static function after_form_definition(after_form_definition $hook): void {
        global $DB;

        $course = $hook->formwrapper->get_course();
        $courseid = !empty($course->id) ? (int)$course->id : 0;
        $context = $courseid ? context_course::instance($courseid) : context_system::instance();

        if (!is_siteadmin() && !has_capability('moodle/course:update', $context) && !has_capability('enrol/trophy:config', $context)) {
            return;
        }

        $mform = $hook->mform;

        $mform->addElement('header', 'trophy_rewards_hdr', get_string('credit_rewards_hdr', 'enrol_trophy'));

        // 1. Points Reward Section.
        $mform->addElement('advcheckbox', 'enrol_trophy_givepoints', get_string('givepoints', 'enrol_trophy'));
        $mform->addHelpButton('enrol_trophy_givepoints', 'givepoints', 'enrol_trophy');
        $mform->setDefault('enrol_trophy_givepoints', 0);

        $mform->addElement('text', 'enrol_trophy_pointreward', get_string('pointreward', 'enrol_trophy'));
        $mform->setType('enrol_trophy_pointreward', PARAM_INT);
        $mform->addHelpButton('enrol_trophy_pointreward', 'pointreward', 'enrol_trophy');
        $mform->setDefault('enrol_trophy_pointreward', 0);
        $mform->disabledIf('enrol_trophy_pointreward', 'enrol_trophy_givepoints', 'notchecked');

        // 2. Trophy Reward Section.
        $mform->addElement('advcheckbox', 'enrol_trophy_givemedal', get_string('givemedal', 'enrol_trophy'));
        $mform->addHelpButton('enrol_trophy_givemedal', 'givemedal', 'enrol_trophy');
        $mform->setDefault('enrol_trophy_givemedal', 0);

        $medalamounts = [];
        for ($i = 1; $i <= 10; $i++) {
            $medalamounts[$i] = (string)$i;
        }
        $mform->addElement('select', 'enrol_trophy_medalamount', get_string('medalreward', 'enrol_trophy'), $medalamounts);
        $mform->addHelpButton('enrol_trophy_medalamount', 'medalreward', 'enrol_trophy');
        $mform->setDefault('enrol_trophy_medalamount', 1);
        $mform->disabledIf('enrol_trophy_medalamount', 'enrol_trophy_givemedal', 'notchecked');

        if ($courseid) {
            $courserec = $DB->get_record('enrol_trophy_courses', ['courseid' => $courseid]);
            if ($courserec) {
                $givepoints = !empty($courserec->givepoints) || (!empty($courserec->creditreward) && $courserec->creditreward > 0);
                $pointreward = !empty($courserec->pointreward) ? (int)$courserec->pointreward : (int)($courserec->creditreward ?? 0);

                $mform->setDefault('enrol_trophy_givepoints', $givepoints ? 1 : 0);
                $mform->setDefault('enrol_trophy_pointreward', $pointreward);

                $mform->setDefault('enrol_trophy_givemedal', !empty($courserec->givemedal) ? 1 : 0);
                $mform->setDefault('enrol_trophy_medalamount', !empty($courserec->medalreward) ? (int)$courserec->medalreward : 1);
            }
        }
    }

    /**
     * Ensures the saved credit and trophy reward values are properly populated on the form.
     *
     * @param after_form_definition_after_data $hook
     * @return void
     */
    public static function after_form_definition_after_data(after_form_definition_after_data $hook): void {
        global $DB;

        $course = $hook->formwrapper->get_course();
        $courseid = !empty($course->id) ? (int)$course->id : 0;
        if (!$courseid) {
            return;
        }

        $mform = $hook->mform;
        if ($mform->isSubmitted()) {
            return;
        }
        if ($mform->elementExists('enrol_trophy_givepoints')) {
            $courserec = $DB->get_record('enrol_trophy_courses', ['courseid' => $courseid]);
            if ($courserec) {
                $givepoints = !empty($courserec->givepoints) || (!empty($courserec->creditreward) && $courserec->creditreward > 0);
                $pointreward = !empty($courserec->pointreward) ? (int)$courserec->pointreward : (int)($courserec->creditreward ?? 0);

                if ($el = $mform->getElement('enrol_trophy_givepoints')) {
                    $el->setValue($givepoints ? 1 : 0);
                }
                if ($el = $mform->getElement('enrol_trophy_pointreward')) {
                    $el->setValue($pointreward);
                }
                if ($el = $mform->getElement('enrol_trophy_givemedal')) {
                    $el->setValue(!empty($courserec->givemedal) ? 1 : 0);
                }
                if ($el = $mform->getElement('enrol_trophy_medalamount')) {
                    $el->setValue(!empty($courserec->medalreward) ? (int)$courserec->medalreward : 1);
                }
            }
        }
    }

    /**
     * Handles saving of the course completion reward after form submission.
     *
     * @param after_form_submission $hook
     * @return void
     */
    public static function after_form_submission(after_form_submission $hook): void {
        global $DB;

        $data = $hook->get_data();
        if (empty($data->id) || !property_exists($data, 'enrol_trophy_givepoints')) {
            return;
        }

        $courseid = (int)$data->id;
        $context = context_course::instance($courseid, IGNORE_MISSING);
        if (!$context || (!is_siteadmin() && !has_capability('moodle/course:update', $context) && !has_capability('enrol/trophy:config', $context))) {
            return;
        }

        $givepoints = !empty($data->enrol_trophy_givepoints) ? 1 : 0;
        $pointreward = $givepoints ? max(0, (int)clean_param($data->enrol_trophy_pointreward ?? 0, PARAM_INT)) : 0;
        $givemedal = !empty($data->enrol_trophy_givemedal) ? 1 : 0;
        $medalamount = $givemedal ? max(1, min(10, (int)clean_param($data->enrol_trophy_medalamount ?? 1, PARAM_INT))) : 0;

        $existing = $DB->get_record('enrol_trophy_courses', ['courseid' => $courseid]);
        if ($existing) {
            $existing->givepoints = $givepoints;
            $existing->pointreward = $pointreward;
            $existing->pointcategoryid = 0;
            $existing->givemedal = $givemedal;
            $existing->medaltype = 'trophy';
            $existing->medalreward = $medalamount;
            $existing->medalcategoryid = 0;
            $existing->creditreward = $pointreward;
            $existing->rewardcategoryid = 0;
            $DB->update_record('enrol_trophy_courses', $existing);
        } else if ($givepoints || $givemedal) {
            $record = new stdClass();
            $record->courseid = $courseid;
            $record->givepoints = $givepoints;
            $record->pointreward = $pointreward;
            $record->pointcategoryid = 0;
            $record->givemedal = $givemedal;
            $record->medaltype = 'trophy';
            $record->medalreward = $medalamount;
            $record->medalcategoryid = 0;
            $record->creditreward = $pointreward;
            $record->rewardcategoryid = 0;
            $DB->insert_record('enrol_trophy_courses', $record);
        }
    }

    /**
     * Cleans up course credit settings when a course is deleted.
     *
     * @param before_course_deleted $hook
     * @return void
     */
    public static function before_course_deleted(before_course_deleted $hook): void {
        global $DB;

        $courseid = (int)$hook->course->id;
        if ($courseid) {
            $DB->delete_records('enrol_trophy_courses', ['courseid' => $courseid]);
            $DB->delete_records('enrol_trophy_rules', ['courseid' => $courseid]);
            $DB->delete_records('enrol_trophy_rewards', ['courseid' => $courseid]);
        }
    }
}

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
 * Backup definition for enrol_trophy.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Backup plugin class for trophy enrolment instances, course rewards, and activity point rules.
 */
class backup_enrol_trophy_plugin extends backup_enrol_plugin {
    /**
     * Define backup structure attached to each enrol_trophy instance.
     *
     * @return backup_plugin_element
     */
    protected function define_enrol_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../enrol', 'trophy');
        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        $config = new backup_nested_element('enrol_trophy_config', ['id'], [
            'instance',
            'costmode',
            'creditrequired',
            'medalrequired',
            'medaltype',
            'consumptionmode',
            'creditreward',
        ]);
        $pluginwrapper->add_child($config);
        $config->set_source_table('enrol_trophy', ['instance' => backup::VAR_PARENTID]);

        $courseconfig = new backup_nested_element('enrol_trophy_course', ['id'], [
            'courseid',
            'givepoints',
            'pointreward',
            'pointcategoryid',
            'givemedal',
            'medalreward',
            'medalcategoryid',
            'medaltype',
            'creditreward',
            'rewardcategoryid',
        ]);
        $pluginwrapper->add_child($courseconfig);
        $courseconfig->set_source_table('enrol_trophy_courses', ['courseid' => backup::VAR_COURSEID]);

        return $plugin;
    }

    /**
     * Define backup structure attached to course-level plugin hooks (rewards and activity point rules).
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $pluginwrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($pluginwrapper);

        $courseconfig = new backup_nested_element('enrol_trophy_course', ['id'], [
            'courseid',
            'givepoints',
            'pointreward',
            'pointcategoryid',
            'givemedal',
            'medalreward',
            'medalcategoryid',
            'medaltype',
            'creditreward',
            'rewardcategoryid',
        ]);
        $pluginwrapper->add_child($courseconfig);
        $courseconfig->set_source_table('enrol_trophy_courses', ['courseid' => backup::VAR_COURSEID]);

        $rules = new backup_nested_element('enrol_trophy_rules');
        $rule = new backup_nested_element('enrol_trophy_rule', ['id'], [
            'courseid',
            'name',
            'triggertype',
            'cmid',
            'currencytype',
            'amount',
            'categoryid',
            'recurrencemode',
            'cooldownseconds',
            'maxgrants',
            'configjson',
            'enabled',
            'timecreated',
            'timemodified',
        ]);
        $pluginwrapper->add_child($rules);
        $rules->add_child($rule);
        $rule->set_source_table('enrol_trophy_rules', ['courseid' => backup::VAR_COURSEID]);

        return $plugin;
    }
}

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
 * Trophy enrolment plugin edit form (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for editing a trophy enrolment instance.
 */
class enrol_trophy_edit_form extends moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    public function definition(): void {
        $mform = $this->_form;

        [$instance, $plugin, $context] = $this->_customdata;

        $mform->addElement('header', 'header', get_string('pluginname', 'enrol_trophy'));

        $mform->addElement('text', 'name', get_string('custominstancename', 'enrol'));
        $mform->setType('name', PARAM_TEXT);

        $options = [
            ENROL_INSTANCE_ENABLED  => get_string('yes'),
            ENROL_INSTANCE_DISABLED => get_string('no'),
        ];
        $mform->addElement('select', 'status', get_string('status', 'enrol_trophy'), $options);
        $mform->addHelpButton('status', 'status', 'enrol_trophy');
        $mform->setDefault('status', $plugin->get_config('status'));

        global $CFG;
        require_once($CFG->dirroot . '/enrol/trophy/locallib.php');

        // Cost Mode & Requirement settings (Points or Trophy).
        $costmodes = [
            'points_only' => get_string('costmode_points', 'enrol_trophy'),
            'medal_only'  => get_string('costmode_medal', 'enrol_trophy'),
        ];
        $mform->addElement('select', 'costmode', get_string('costmode', 'enrol_trophy'), $costmodes);
        $mform->addHelpButton('costmode', 'costmode', 'enrol_trophy');
        $mform->setDefault('costmode', enrol_trophy_normalize_costmode($instance->costmode ?? null));

        // Points cost.
        $mform->addElement('text', 'creditrequired', get_string('creditrequired', 'enrol_trophy'));
        $mform->setType('creditrequired', PARAM_INT);
        $mform->addHelpButton('creditrequired', 'creditrequired', 'enrol_trophy');
        $defaultcost = isset($instance->creditrequired) ? (int)$instance->creditrequired : 10;
        $mform->setDefault('creditrequired', $defaultcost);
        $mform->hideIf('creditrequired', 'costmode', 'eq', 'medal_only');

        // Trophy cost.
        $medalamounts = [];
        for ($i = 1; $i <= 10; $i++) {
            $medalamounts[$i] = (string)$i;
        }
        $mform->addElement('select', 'medalrequired', get_string('medalrequired', 'enrol_trophy'), $medalamounts);
        $mform->addHelpButton('medalrequired', 'medalrequired', 'enrol_trophy');
        $mform->setDefault('medalrequired', isset($instance->medalrequired) ? (int)$instance->medalrequired : 1);
        $mform->hideIf('medalrequired', 'costmode', 'eq', 'points_only');

        // Dual-mechanic gating (Spend vs. Hold Prerequisite).
        $consumptionoptions = [
            'auto'  => get_string('consumptionmode_auto', 'enrol_trophy'),
            'spend' => get_string('consumptionmode_spend', 'enrol_trophy'),
            'hold'  => get_string('consumptionmode_hold', 'enrol_trophy'),
        ];
        $defaultcmode = $plugin->get_config('default_consumptionmode') ?: 'auto';
        $mform->addElement('select', 'consumptionmode', get_string('consumptionmode', 'enrol_trophy'), $consumptionoptions);
        $mform->addHelpButton('consumptionmode', 'consumptionmode', 'enrol_trophy');
        $mform->setDefault('consumptionmode', $instance->consumptionmode ?? $defaultcmode);

        $options = [1 => get_string('yes'), 0 => get_string('no')];

        $mform->addElement('select', 'customint6', get_string('newenrols', 'enrol_trophy'), $options);
        $mform->addHelpButton('customint6', 'newenrols', 'enrol_trophy');
        $mform->setDefault('customint6', $plugin->get_config('newenrols'));

        if ($instance->id) {
            $roles = get_default_enrol_roles($context, $instance->roleid);
        } else {
            $roles = get_default_enrol_roles($context, $plugin->get_config('roleid'));
        }
        $mform->addElement('select', 'roleid', get_string('defaultrole', 'enrol_trophy'), $roles);
        $mform->setDefault('roleid', $plugin->get_config('roleid'));

        $mform->addElement('duration', 'enrolperiod', get_string('enrolperiod', 'enrol_trophy'), [
            'optional'    => true,
            'defaultunit' => 86400,
        ]);
        $mform->setDefault('enrolperiod', $plugin->get_config('enrolperiod'));
        $mform->addHelpButton('enrolperiod', 'enrolperiod', 'enrol_trophy');

        $mform->addElement('date_time_selector', 'enrolstartdate', get_string('enrolstartdate', 'enrol_trophy'), [
            'optional' => true,
        ]);
        $mform->setDefault('enrolstartdate', 0);
        $mform->addHelpButton('enrolstartdate', 'enrolstartdate', 'enrol_trophy');

        $mform->addElement('date_time_selector', 'enrolenddate', get_string('enrolenddate', 'enrol_trophy'), [
            'optional' => true,
        ]);
        $mform->setDefault('enrolenddate', 0);
        $mform->addHelpButton('enrolenddate', 'enrolenddate', 'enrol_trophy');

        $options = [
            0 => get_string('no'),
            1 => get_string('expirynotifyenroller', 'enrol_trophy'),
            2 => get_string('expirynotifyall', 'enrol_trophy'),
        ];
        $mform->addElement('select', 'expirynotify', get_string('expirynotify', 'enrol_trophy'), $options);
        $mform->setDefault('expirynotify', $plugin->get_config('expirynotify'));
        $mform->addHelpButton('expirynotify', 'expirynotify', 'enrol_trophy');

        $mform->addElement('duration', 'expirythreshold', get_string('expirythreshold', 'core_enrol'), [
            'optional'    => false,
            'defaultunit' => 86400,
        ]);
        $mform->setDefault('expirythreshold', $plugin->get_config('expirythreshold'));
        $mform->addHelpButton('expirythreshold', 'expirythreshold', 'core_enrol');
        $mform->disabledIf('expirythreshold', 'expirynotify', 'eq', 0);

        $mform->addElement('text', 'customint3', get_string('maxenrolled', 'enrol_trophy'));
        $mform->setType('customint3', PARAM_INT);
        $mform->addHelpButton('customint3', 'maxenrolled', 'enrol_trophy');
        $mform->setDefault('customint3', $plugin->get_config('maxenrolled'));

        $mform->addElement('advcheckbox', 'customint4', get_string('sendcoursewelcomemessage', 'enrol_trophy'));
        $mform->setDefault('customint4', $plugin->get_config('sendcoursewelcomemessage'));
        $mform->addHelpButton('customint4', 'sendcoursewelcomemessage', 'enrol_trophy');

        $options = [
            0 => get_string('no'),
            1 => get_string('yes'),
        ];
        $mform->addElement('select', 'customint5', get_string('passwordreq', 'enrol_trophy'), $options);
        $mform->setDefault('customint5', $plugin->get_config('passwordreq'));
        $mform->addHelpButton('customint5', 'passwordreq', 'enrol_trophy');

        $mform->addElement('passwordunmask', 'customchar1', get_string('password', 'enrol_trophy'));
        $mform->setType('customchar1', PARAM_RAW);
        $mform->addHelpButton('customchar1', 'password', 'enrol_trophy');
        $mform->disabledIf('customchar1', 'customint5', 'eq', 0);

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $this->add_action_buttons(true, ($instance->id ? null : get_string('addinstance', 'enrol')));

        $this->set_data($instance);
    }

    /**
     * Validate the form data.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        if ($data['status'] == ENROL_INSTANCE_ENABLED) {
            if (!empty($data['enrolenddate']) && $data['enrolenddate'] < $data['enrolstartdate']) {
                $errors['enrolenddate'] = get_string('enrolenddaterror', 'enrol_trophy');
            }

            if (!empty($data['expirynotify']) && $data['expirythreshold'] < 86400) {
                $errors['expirythreshold'] = get_string('errorthresholdlow', 'core_enrol');
            }

            $costmode = enrol_trophy_normalize_costmode($data['costmode'] ?? 'points_only');
            if ($costmode === 'points_only') {
                if (!isset($data['creditrequired']) || !is_numeric($data['creditrequired']) || (int)$data['creditrequired'] <= 0) {
                    $errors['creditrequired'] = get_string('required');
                }
            } else if ($costmode === 'medal_only') {
                if (!isset($data['medalrequired']) || !is_numeric($data['medalrequired']) || (int)$data['medalrequired'] < 1) {
                    $errors['medalrequired'] = get_string('required');
                }
            }
        }

        return $errors;
    }
}

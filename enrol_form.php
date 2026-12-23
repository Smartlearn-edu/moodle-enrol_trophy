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
 * Trophy enrolment form (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use enrol_trophy\local\enrol_evaluator;

/**
 * Trophy enrolment form class.
 */
class enrol_trophy_enrol_form extends moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    public function definition(): void {
        global $USER, $OUTPUT, $DB;

        $mform = $this->_form;
        if (is_array($this->_customdata)) {
            $instance = $this->_customdata['instance'];
            $eval = $this->_customdata['eval'] ?? null;
        } else {
            $instance = $this->_customdata;
            $eval = null;
        }

        if ($eval === null) {
            $course = $DB->get_record('course', ['id' => $instance->courseid], '*', MUST_EXIST);
            $eval = enrol_evaluator::evaluate($instance, $course, (int)$USER->id);
        }

        $costlabel = s(get_string('cost', 'enrol_trophy'));
        $yourballabel = s(get_string('yourbalance', 'enrol_trophy'));
        $incatlabel = s(get_string('in_category', 'enrol_trophy', $eval->categoryname));
        $ptslabel = s($eval->ptslabel);
        $pts = s($eval->pointscost . ' ' . $eval->ptslabel);

        $msg = '';
        if ($eval->costmode === enrol_evaluator::COST_MEDAL) {
            $msg = "{$costlabel} <strong>{$eval->medaldisplay} {$incatlabel}</strong><br />" .
                "{$yourballabel} {$eval->mymedaldisplay}";
            if (!$eval->canmedal) {
                $details = (object)[
                    'required'  => (string)$eval->medalscost,
                    'name'      => $eval->medaldisplay,
                    'available' => $eval->mymedaldisplay,
                    'category'  => $eval->categoryname,
                ];
                $msgstr = get_string('insufficientmedal', 'enrol_trophy', $details);
                $mform->addElement('html', $OUTPUT->notification($msgstr, 'error'));
                return;
            }
        } else {
            $msg = "{$costlabel} <strong>{$pts} {$incatlabel}</strong><br />" .
                "{$yourballabel} {$eval->availablepoints} {$ptslabel}";
            if (!$eval->canpoints) {
                $details = (object)[
                    'required'  => (string)$eval->pointscost,
                    'available' => (string)$eval->availablepoints,
                    'category'  => $eval->categoryname,
                ];
                $msgstr = get_string('insufficientpoints', 'enrol_trophy', $details);
                $mform->addElement('html', $OUTPUT->notification($msgstr, 'error'));
                return;
            }
        }

        $ishold = ($eval->effectivemode === enrol_evaluator::MODE_HOLD);
        $badgeclass = $ishold ? 'bg-info text-dark' : 'bg-secondary';
        $modebadge = $ishold
            ? get_string('badge_hold', 'enrol_trophy')
            : get_string('badge_spend', 'enrol_trophy');
        $modenotice = $ishold
            ? get_string('consumptionnotice_hold', 'enrol_trophy')
            : get_string('consumptionnotice_spend', 'enrol_trophy');

        $msg .= '<div class="mt-2">' .
            html_writer::tag('span', s($modebadge), ['class' => 'badge ' . $badgeclass . ' me-2']) .
            html_writer::tag('span', s($modenotice), ['class' => 'small']) .
            '</div>';

        $mform->addElement('html', html_writer::tag('div', $msg, ['class' => 'alert alert-info mb-3']));

        if ($instance->customint5) {
            $mform->addElement('passwordunmask', 'enrolpassword', get_string('password', 'enrol_trophy'));
            $mform->addRule('enrolpassword', get_string('required'), 'required', null, 'client');
        }

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->setDefault('id', $instance->id);

        $mform->addElement('hidden', 'instance');
        $mform->setType('instance', PARAM_INT);
        $mform->setDefault('instance', $instance->id);

        $this->add_action_buttons(false, get_string('enrolme', 'core_enrol'));
    }

    /**
     * Validate the form inputs.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        global $DB;

        $errors = parent::validation($data, $files);
        $instance = $DB->get_record('enrol', ['id' => $data['instance'], 'enrol' => 'trophy'], '*', MUST_EXIST);

        if ($instance->customint5) {
            if ($instance->customchar1 !== $data['enrolpassword']) {
                $errors['enrolpassword'] = get_string('passwordinvalid', 'enrol_trophy');
            }
        }

        return $errors;
    }
}

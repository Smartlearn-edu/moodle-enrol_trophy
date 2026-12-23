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

namespace enrol_trophy\external;

use context_course;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use moodle_exception;
use stdClass;

/**
 * External API to self-enrol into a Trophy-gated course from the Moodle Mobile App.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrol_self extends external_api {
    /**
     * Define parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'instanceid'    => new external_value(PARAM_INT, 'Enrolment instance ID'),
            'paywith'       => new external_value(PARAM_ALPHA, 'Payment leg (points or medal)', VALUE_DEFAULT, 'points'),
            'enrolpassword' => new external_value(PARAM_RAW, 'Optional enrolment key', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Execute web service.
     *
     * @param int $instanceid Enrol instance ID.
     * @param string $paywith Payment leg ('points' or 'medal').
     * @param string $enrolpassword Optional enrolment key.
     * @return array
     */
    public static function execute(
        int $instanceid,
        string $paywith = 'points',
        string $enrolpassword = ''
    ): array {
        global $DB;

        $params = self::validate_parameters(self::execute_parameters(), [
            'instanceid'    => $instanceid,
            'paywith'       => $paywith,
            'enrolpassword' => $enrolpassword,
        ]);

        if (isguestuser()) {
            throw new moodle_exception('noguestaccess', 'core');
        }

        $instance = $DB->get_record('enrol', [
            'id'    => (int)$params['instanceid'],
            'enrol' => 'trophy',
        ], '*', MUST_EXIST);

        $context = context_course::instance((int)$instance->courseid, MUST_EXIST);
        self::validate_context($context);
        require_capability('enrol/trophy:enrolself', $context);

        $plugin = enrol_get_plugin('trophy');
        if (!$plugin) {
            return [
                'status'   => false,
                'courseid' => (int)$instance->courseid,
                'message'  => get_string('cantenrol', 'enrol_trophy'),
            ];
        }

        $data = new stdClass();
        $data->paywith = ($params['paywith'] === 'medal') ? 'medal' : 'points';
        $data->enrolpassword = $params['enrolpassword'];

        $res = $plugin->enrol_self($instance, $data);
        return [
            'status'   => !empty($res['status']),
            'courseid' => (int)$instance->courseid,
            'message'  => (string)($res['message'] ?? $res['error'] ?? ''),
        ];
    }

    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'status'   => new external_value(PARAM_BOOL, 'True if enrolment succeeded'),
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'message'  => new external_value(PARAM_TEXT, 'Status or error message'),
        ]);
    }
}

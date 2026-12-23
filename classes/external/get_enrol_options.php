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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_trophy\local\enrol_evaluator;
use moodle_exception;

/**
 * External API to inspect Trophy enrolment instances and eligibility for a course.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_enrol_options extends external_api {
    /**
     * Define parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    /**
     * Execute web service.
     *
     * @param int $courseid Course ID.
     * @return array
     */
    public static function execute(int $courseid): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
        ]);

        if (isguestuser()) {
            throw new moodle_exception('noguestaccess', 'core');
        }

        $course = get_course($params['courseid']);
        $context = context_course::instance($course->id);
        self::validate_context($context);

        $enrolled = is_enrolled($context, $USER, '', true);
        $instances = $DB->get_records('enrol', [
            'courseid' => $course->id,
            'enrol'    => 'trophy',
            'status'   => ENROL_INSTANCE_ENABLED,
        ], 'sortorder ASC');

        $costrecs = [];
        if (!empty($instances)) {
            $recs = $DB->get_records_list('enrol_trophy', 'instance', array_keys($instances), '', '*', IGNORE_MULTIPLE);
            foreach ($recs as $cr) {
                $costrecs[(int)$cr->instance] = $cr;
            }
        }

        $options = [];
        foreach ($instances as $instance) {
            if (empty($instance->customint6)) {
                continue;
            }
            $costrec = $costrecs[(int)$instance->id] ?? null;
            $eval = enrol_evaluator::evaluate($instance, $course, (int)$USER->id, $costrec);

            if ($eval->costmode === enrol_evaluator::COST_MEDAL) {
                $canenrol = $eval->canmedal;
                $paywith = 'medal';
            } else {
                $canenrol = $eval->canpoints;
                $paywith = 'points';
            }

            $options[] = [
                'instanceid'      => (int)$instance->id,
                'name'            => format_string($instance->name ?: get_string('pluginname', 'enrol_trophy')),
                'costmode'        => $eval->costmode,
                'consumptionmode' => $eval->effectivemode,
                'categoryname'    => $eval->categoryname,
                'pointscost'      => (int)$eval->pointscost,
                'availablepoints' => (int)$eval->availablepoints,
                'medalscost'      => (int)$eval->medalscost,
                'availablemedals' => (int)$eval->availablemedals,
                'chcost'          => 0.0,
                'availablech'     => 0.0,
                'canenrol'        => $canenrol && !$enrolled,
                'defaultpaywith'  => $paywith,
            ];
        }

        return [
            'courseid'   => (int)$course->id,
            'isenrolled' => $enrolled,
            'options'    => $options,
        ];
    }

    /**
     * Define return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'courseid'   => new external_value(PARAM_INT, 'Course ID'),
            'isenrolled' => new external_value(PARAM_BOOL, 'Whether user is already enrolled'),
            'options'    => new external_multiple_structure(new external_single_structure([
                'instanceid'      => new external_value(PARAM_INT, 'Enrol instance ID'),
                'name'            => new external_value(PARAM_TEXT, 'Instance name'),
                'costmode'        => new external_value(PARAM_TEXT, 'Cost mode'),
                'consumptionmode' => new external_value(PARAM_TEXT, 'spend or hold'),
                'categoryname'    => new external_value(PARAM_TEXT, 'Wallet scope name'),
                'pointscost'      => new external_value(PARAM_INT, 'Points required'),
                'availablepoints' => new external_value(PARAM_INT, 'Available points'),
                'medalscost'      => new external_value(PARAM_INT, 'Trophies required'),
                'availablemedals' => new external_value(PARAM_INT, 'Available trophies'),
                'chcost'          => new external_value(PARAM_FLOAT, 'Reserved compatibility field'),
                'availablech'     => new external_value(PARAM_FLOAT, 'Reserved compatibility field'),
                'canenrol'        => new external_value(PARAM_BOOL, 'Whether user can enrol'),
                'defaultpaywith'  => new external_value(PARAM_TEXT, 'Suggested paywith leg'),
            ])),
        ]);
    }
}

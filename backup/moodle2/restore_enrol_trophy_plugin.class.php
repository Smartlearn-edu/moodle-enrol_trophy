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
 * Restore definition for enrol_trophy.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restore plugin class for trophy enrolment instances, course rewards, and activity point rules.
 */
class restore_enrol_trophy_plugin extends restore_enrol_plugin {
    /** @var array<int, int> Map of newly inserted rule ID => original cmid pending post-restore remapping. */
    private array $restoredrulecmids = [];

    /**
     * Define restore paths for enrol_trophy instance data.
     *
     * @return restore_path_element[]
     */
    protected function define_enrol_plugin_structure() {
        return [
            new restore_path_element('enrol_trophy_config', $this->get_pathfor('/enrol_trophy_config')),
            new restore_path_element('enrol_trophy_course', $this->get_pathfor('/enrol_trophy_course')),
        ];
    }

    /**
     * Define restore paths for course-level enrol_trophy reward data and activity rules.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        return [
            new restore_path_element('enrol_trophy_course', $this->get_pathfor('/enrol_trophy_course')),
            new restore_path_element('enrol_trophy_rule', $this->get_pathfor('/enrol_trophy_rules/enrol_trophy_rule')),
        ];
    }

    /**
     * Process restored enrol_trophy configuration row.
     *
     * @param array|stdClass $data Parsed XML element data.
     * @return void
     */
    public function process_enrol_trophy_config($data): void {
        global $DB;

        $data = (object)$data;
        $instanceid = (int)$this->get_new_parentid('enrol');
        if ($instanceid <= 0) {
            return;
        }

        $record = new stdClass();
        $record->instance = $instanceid;
        $record->costmode = \enrol_trophy\local\enrol_evaluator::normalize_costmode($data->costmode ?? 'points_only');
        $record->creditrequired = max(0, (int)($data->creditrequired ?? 0));
        $record->medalrequired = max(0, (int)($data->medalrequired ?? 0));
        $record->medaltype = 'trophy';
        $record->consumptionmode = \enrol_trophy\local\enrol_evaluator::normalize_consumptionmode(
            $data->consumptionmode ?? 'spend'
        );
        $record->creditreward = max(0, (int)($data->creditreward ?? 0));

        if ($existing = $DB->get_record('enrol_trophy', ['instance' => $instanceid])) {
            $record->id = $existing->id;
            $DB->update_record('enrol_trophy', $record);
        } else {
            $DB->insert_record('enrol_trophy', $record);
        }
    }

    /**
     * Process restored enrol_trophy_courses completion reward row.
     *
     * @param array|stdClass $data Parsed XML element data.
     * @return void
     */
    public function process_enrol_trophy_course($data): void {
        global $DB;

        $data = (object)$data;
        $courseid = (int)$this->task->get_courseid();
        if ($courseid <= 0) {
            return;
        }

        $record = new stdClass();
        $record->courseid = $courseid;
        $record->givepoints = !empty($data->givepoints) ? 1 : 0;
        $record->pointreward = max(0, (int)($data->pointreward ?? 0));
        $record->pointcategoryid = 0;
        $record->givemedal = !empty($data->givemedal) ? 1 : 0;
        $record->medalreward = max(0, (int)($data->medalreward ?? 0));
        $record->medalcategoryid = 0;
        $record->medaltype = 'trophy';
        $record->creditreward = max(0, (int)($data->creditreward ?? 0));
        $record->rewardcategoryid = 0;

        if ($existing = $DB->get_record('enrol_trophy_courses', ['courseid' => $courseid])) {
            $record->id = $existing->id;
            $DB->update_record('enrol_trophy_courses', $record);
        } else {
            $DB->insert_record('enrol_trophy_courses', $record);
        }
    }

    /**
     * Process restored enrol_trophy_rules row (scoped to Free activity Points rules).
     *
     * @param array|stdClass $data Parsed XML element data.
     * @return void
     */
    public function process_enrol_trophy_rule($data): void {
        global $DB;

        $data = (object)$data;
        $courseid = (int)$this->task->get_courseid();
        if ($courseid <= 0) {
            return;
        }

        $now = time();
        $oldcmid = max(0, (int)($data->cmid ?? 0));

        $record = new stdClass();
        $record->courseid = $courseid;
        $record->name = trim((string)($data->name ?? 'Activity Points'));
        $record->triggertype = 'activity_complete';
        $record->cmid = 0;
        $record->currencytype = 'points';
        $record->amount = max(0.0, (float)($data->amount ?? 0));
        $record->categoryid = 0;
        $record->recurrencemode = 'once';
        $record->cooldownseconds = 0;
        $record->maxgrants = 0;
        $record->configjson = isset($data->configjson) ? (string)$data->configjson : null;
        $record->enabled = !empty($data->enabled) ? 1 : 0;
        $record->timecreated = (int)($data->timecreated ?? $now);
        $record->timemodified = $now;

        $newid = $DB->insert_record('enrol_trophy_rules', $record);
        if ($oldcmid > 0) {
            $this->restoredrulecmids[(int)$newid] = $oldcmid;
        }
    }

    /**
     * Remap restored rule course-module IDs after all course modules are restored.
     *
     * @return void
     */
    protected function after_restore_course() {
        global $DB;

        if (empty($this->restoredrulecmids)) {
            return;
        }

        $cases = [];
        $params = [];
        $ruleids = [];
        $idx = 0;
        foreach ($this->restoredrulecmids as $ruleid => $oldcmid) {
            $newcmid = (int)$this->get_mappingid('course_module', $oldcmid);
            if ($newcmid > 0) {
                $idparam = 'rid' . $idx;
                $cmparam = 'rcm' . $idx;
                $cases[] = "WHEN id = :{$idparam} THEN :{$cmparam}";
                $params[$idparam] = (int)$ruleid;
                $params[$cmparam] = $newcmid;
                $ruleids[] = (int)$ruleid;
                $idx++;
            }
        }

        if (!empty($cases)) {
            [$insql, $inparams] = $DB->get_in_or_equal($ruleids, SQL_PARAMS_NAMED, 'inid');
            $sql = "UPDATE {enrol_trophy_rules}
                       SET cmid = CASE " . implode(' ', $cases) . " END
                     WHERE id {$insql}";
            $DB->execute($sql, array_merge($params, $inparams));
        }

        $this->restoredrulecmids = [];
    }
}

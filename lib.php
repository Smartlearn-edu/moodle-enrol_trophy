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
 * Trophy enrolment plugin main library file (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/locallib.php');

use enrol_trophy\local\currency_registry;
use enrol_trophy\local\enrol_evaluator;
use enrol_trophy\local\ledger_manager;

/**
 * Trophy enrolment plugin class.
 */
class enrol_trophy_plugin extends enrol_plugin {
    /**
     * Returns optional enrolment information icons.
     *
     * @param array $instances All enrol instances of this type in one course.
     * @return array Array of pix_icon.
     */
    public function get_info_icons(array $instances): array {
        $icons = [];
        foreach ($instances as $instance) {
            if (!$instance->customint6) {
                $icons[] = new pix_icon('t/delete', get_string('notavailable'));
                continue;
            }
            if ($instance->customint5) {
                $icons[] = new pix_icon('t/key', get_string('password', 'enrol_trophy'));
            }
        }
        return $icons;
    }

    /**
     * Return true if we can add a new instance to this course.
     *
     * @param int $courseid Course ID.
     * @return bool
     */
    public function can_add_instance($courseid): bool {
        $context = context_course::instance($courseid, MUST_EXIST);
        if (!has_capability('moodle/course:enrolconfig', $context) || !has_capability('enrol/trophy:config', $context)) {
            return false;
        }
        return true;
    }

    /**
     * Add new instance of enrol plugin with default settings.
     *
     * @param stdClass $course Course object.
     * @return int ID of new instance.
     */
    public function add_default_instance($course): int {
        $fields = $this->get_instance_defaults();
        return $this->add_instance($course, $fields);
    }

    /**
     * Get default settings for an instance.
     *
     * @return array
     */
    public function get_instance_defaults(): array {
        $expirynotify = $this->get_config('expirynotify', 0);
        if ($expirynotify == 2) {
            $expirynotify = 1;
            $notifyall = 1;
        } else {
            $notifyall = 0;
        }

        $fields = [];
        $fields['status']          = $this->get_config('status');
        $fields['roleid']          = $this->get_config('roleid');
        $fields['enrolperiod']     = $this->get_config('enrolperiod');
        $fields['expirynotify']    = $expirynotify;
        $fields['notifyall']       = $notifyall;
        $fields['expirythreshold'] = $this->get_config('expirythreshold');
        $fields['customint3']      = $this->get_config('maxenrolled');
        $fields['customint4']      = $this->get_config('sendcoursewelcomemessage');
        $fields['customint5']      = $this->get_config('passwordreq');
        $fields['customint6']      = $this->get_config('newenrols');

        return $fields;
    }

    /**
     * Add new instance of enrol_trophy to specified course.
     *
     * @param stdClass $course Course record.
     * @param array|null $fields Instance fields.
     * @return int ID of new instance.
     */
    public function add_instance($course, ?array $fields = null): int {
        global $DB;

        if ($fields === null) {
            $fields = $this->get_instance_defaults();
        }

        $fields['courseid'] = $course->id;
        $fields['enrol'] = 'trophy';
        $fields['timecreated'] = time();
        $fields['timemodified'] = $fields['timecreated'];

        $costmode = enrol_evaluator::normalize_costmode($fields['costmode'] ?? 'points_only');
        $creditrequired = isset($fields['creditrequired']) ? (int)$fields['creditrequired'] : 10;
        $medalrequired = isset($fields['medalrequired']) ? (int)$fields['medalrequired'] : 1;
        $defaultcmode = $this->get_config('default_consumptionmode') ?: 'auto';
        $consumptionmode = enrol_evaluator::normalize_consumptionmode($fields['consumptionmode'] ?? null, $defaultcmode);

        unset(
            $fields['id'],
            $fields['costmode'],
            $fields['creditrequired'],
            $fields['medalrequired'],
            $fields['medaltype'],
            $fields['consumptionmode'],
            $fields['creditreward']
        );

        $id = $DB->insert_record('enrol', $fields);

        $creditrecord = new stdClass();
        $creditrecord->instance = $id;
        $creditrecord->costmode = $costmode;
        $creditrecord->creditrequired = $creditrequired;
        $creditrecord->medalrequired = $medalrequired;
        $creditrecord->medaltype = 'trophy';
        $creditrecord->consumptionmode = $consumptionmode;
        $creditrecord->creditreward = 0;
        $DB->insert_record('enrol_trophy', $creditrecord);

        return $id;
    }

    /**
     * Update instance of enrol_trophy.
     *
     * @param stdClass $instance Enrol instance.
     * @param stdClass $data Form data.
     * @return bool
     */
    public function update_instance($instance, $data): bool {
        global $DB;

        $instance->status = $data->status;
        $instance->name = $data->name;
        $instance->timemodified = time();
        $instance->roleid = $data->roleid;
        $instance->enrolperiod = $data->enrolperiod;
        $instance->enrolstartdate = $data->enrolstartdate;
        $instance->enrolenddate = $data->enrolenddate;
        $instance->expirynotify = $data->expirynotify;
        $instance->notifyall = ((int)($data->expirynotify ?? 0) === 2) ? 1 : 0;
        $instance->expirythreshold = $data->expirythreshold;
        $instance->customint3 = $data->customint3;
        $instance->customint4 = $data->customint4;
        $instance->customint5 = $data->customint5;
        $instance->customint6 = $data->customint6;
        $instance->customchar1 = isset($data->customchar1) ? $data->customchar1 : '';

        $DB->update_record('enrol', $instance);

        $costmode = enrol_evaluator::normalize_costmode($data->costmode ?? 'points_only');
        $creditrequired = isset($data->creditrequired) ? (int)$data->creditrequired : 10;
        $medalrequired = isset($data->medalrequired) ? (int)$data->medalrequired : 1;
        $consumptionmode = enrol_evaluator::normalize_consumptionmode(
            $data->consumptionmode ?? ($this->get_config('default_consumptionmode') ?: 'auto')
        );

        if ($creditrecord = $DB->get_record('enrol_trophy', ['instance' => $instance->id])) {
            $creditrecord->costmode = $costmode;
            $creditrecord->creditrequired = $creditrequired;
            $creditrecord->medalrequired = $medalrequired;
            $creditrecord->medaltype = 'trophy';
            $creditrecord->consumptionmode = $consumptionmode;
            $creditrecord->creditreward = 0;
            $DB->update_record('enrol_trophy', $creditrecord);
        } else {
            $creditrecord = new stdClass();
            $creditrecord->instance = $instance->id;
            $creditrecord->costmode = $costmode;
            $creditrecord->creditrequired = $creditrequired;
            $creditrecord->medalrequired = $medalrequired;
            $creditrecord->medaltype = 'trophy';
            $creditrecord->consumptionmode = $consumptionmode;
            $creditrecord->creditreward = 0;
            $DB->insert_record('enrol_trophy', $creditrecord);
        }

        return true;
    }

    /**
     * Delete instance of enrol_trophy.
     *
     * @param stdClass $instance Enrol instance.
     * @return void
     */
    public function delete_instance($instance): void {
        global $DB;

        $DB->delete_records('enrol_trophy', ['instance' => $instance->id]);
        parent::delete_instance($instance);
    }

    /**
     * Unenrol user from course.
     *
     * @param stdClass $instance Course enrol instance.
     * @param int $userid User ID.
     * @return void
     */
    public function unenrol_user(stdClass $instance, $userid) {
        parent::unenrol_user($instance, $userid);
    }

    /**
     * Returns link to page which may be used to add new instance of enrolment plugin in course.
     *
     * @param int $courseid Course ID.
     * @return moodle_url|null Page url.
     */
    public function get_newinstance_link($courseid): ?moodle_url {
        $context = context_course::instance($courseid, MUST_EXIST);

        if (!has_capability('moodle/course:enrolconfig', $context) || !has_capability('enrol/trophy:config', $context)) {
            return null;
        }

        return new moodle_url('/enrol/trophy/edit.php', ['courseid' => $courseid]);
    }

    /**
     * Is it possible to delete enrol instance via standard UI?
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_delete_instance($instance): bool {
        $context = context_course::instance($instance->courseid);
        return has_capability('enrol/trophy:config', $context);
    }

    /**
     * Is it possible to hide/show enrol instance via standard UI?
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_hide_show_instance($instance): bool {
        $context = context_course::instance($instance->courseid);
        return has_capability('enrol/trophy:config', $context);
    }

    /**
     * Does this plugin allow manual unenrolment of a specific user?
     *
     * @param stdClass $instance Course enrol instance.
     * @param stdClass $ue Record from user_enrolments table.
     * @return bool
     */
    public function allow_unenrol_user(stdClass $instance, stdClass $ue): bool {
        return true;
    }

    /**
     * Does this plugin allow manual changes in user_enrolments table?
     *
     * @param stdClass $instance Course enrol instance.
     * @return bool
     */
    public function allow_manage(stdClass $instance): bool {
        return true;
    }

    /**
     * Does this plugin allow manual unenrolment of all users?
     *
     * @param stdClass $instance Course enrol instance.
     * @return bool
     */
    public function allow_unenrol(stdClass $instance): bool {
        return true;
    }

    /**
     * Self enrol user into course using dual-mechanic spend or hold verification.
     *
     * @param stdClass $instance Enrolment instance.
     * @param stdClass|null $data Data needed for enrolment.
     * @return array Status and message or error.
     */
    public function enrol_self(stdClass $instance, ?stdClass $data = null): array {
        global $DB, $USER;

        $context = context_course::instance($instance->courseid, MUST_EXIST);

        if (!isloggedin() || isguestuser()) {
            return ['status' => false, 'error' => get_string('noguestaccess', 'core')];
        }

        if (is_enrolled($context, $USER, '', true)) {
            return ['status' => false, 'error' => get_string('youenrolledincourse', 'enrol')];
        }

        if (!has_capability('enrol/trophy:enrolself', $context)) {
            return ['status' => false, 'error' => get_string('cantenrol', 'enrol_trophy')];
        }

        if ($instance->status != ENROL_INSTANCE_ENABLED) {
            return ['status' => false, 'error' => get_string('cantenrol', 'enrol_trophy')];
        }

        if (!$instance->customint6) {
            return ['status' => false, 'error' => get_string('cantenrol', 'enrol_trophy')];
        }

        if ($instance->enrolstartdate != 0 && $instance->enrolstartdate > time()) {
            $msg = get_string('canntenrolearly', 'enrol_trophy', userdate($instance->enrolstartdate));
            return ['status' => false, 'error' => $msg];
        }

        if ($instance->enrolenddate != 0 && $instance->enrolenddate < time()) {
            $msg = get_string('canntenrollate', 'enrol_trophy', userdate($instance->enrolenddate));
            return ['status' => false, 'error' => $msg];
        }

        if ($instance->customint3 > 0) {
            $count = $DB->count_records('user_enrolments', ['enrolid' => $instance->id]);
            if ($count >= $instance->customint3) {
                return ['status' => false, 'error' => get_string('maxenrolledreached', 'enrol_trophy')];
            }
        }

        if ($instance->customint5 && (empty($data) || empty($data->enrolpassword))) {
            return ['status' => false, 'error' => get_string('passwordreq', 'enrol_trophy'), 'form' => true];
        }

        if ($instance->customint5) {
            if (empty($data->enrolpassword) || $data->enrolpassword !== $instance->customchar1) {
                return ['status' => false, 'error' => get_string('passwordinvalid', 'enrol_trophy'), 'form' => true];
            }
        }

        $course = $DB->get_record('course', ['id' => $instance->courseid], '*', MUST_EXIST);
        $costrec = $DB->get_record('enrol_trophy', ['instance' => $instance->id]);
        $eval = enrol_evaluator::evaluate($instance, $course, (int)$USER->id, $costrec);

        $paywith = !empty($data->paywith) ? $data->paywith : optional_param('paywith', 'points', PARAM_ALPHA);
        $plan = enrol_evaluator::build_operations($eval, $paywith);
        if (!$plan['status']) {
            return $plan;
        }

        $transaction = $DB->start_delegated_transaction();
        try {
            foreach ($plan['operations'] as $op) {
                if ($op['mode'] === enrol_evaluator::MODE_HOLD) {
                    $bal = ledger_manager::get_total_balance((int)$USER->id, $op['type']);
                    if ($bal + 0.0001 < $op['amount']) {
                        throw new \moodle_exception('insufficientbalance', 'enrol_trophy');
                    }
                    ledger_manager::record_hold_unlock(
                        (int)$USER->id,
                        0,
                        $op['type'],
                        (float)$op['amount'],
                        (int)$instance->id,
                        (int)$USER->id
                    );
                } else {
                    $deducted = ledger_manager::deduct_waterfall(
                        (int)$USER->id,
                        0,
                        $op['type'],
                        (float)$op['amount'],
                        ledger_manager::ACTION_ENROL_SPEND,
                        (int)$instance->id,
                        (int)$USER->id
                    );
                    if ($deducted === false) {
                        throw new \moodle_exception('insufficientbalance', 'enrol_trophy');
                    }
                }
            }

            $timestart = time();
            $timeend = $instance->enrolperiod ? ($timestart + $instance->enrolperiod) : 0;

            $this->enrol_user($instance, $USER->id, $instance->roleid, $timestart, $timeend);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $ignored) {
                // Transaction may already be rolled back.
            }
            $errormsg = ($e instanceof \moodle_exception) ? $e->getMessage() : get_string('insufficientbalance', 'enrol_trophy');
            return ['status' => false, 'error' => $errormsg];
        }

        \enrol_trophy\event\course_unlocked::create([
            'context'       => $context,
            'objectid'      => (int)$instance->id,
            'userid'        => (int)$USER->id,
            'relateduserid' => (int)$USER->id,
            'other'         => [
                'costmode'        => $eval->costmode,
                'consumptionmode' => $plan['consumptionmode'],
                'paywith'         => $paywith,
            ],
        ])->trigger();

        if ($instance->customint4) {
            $this->email_welcome_message($instance, $USER);
        }

        return [
            'status'         => true,
            'message'        => $plan['message'],
            'creditrequired' => $eval->pointscost,
        ];
    }

    /**
     * Creates course enrol form or dual-mechanic Mustache enrolment gate.
     *
     * @param stdClass $instance Enrolment instance.
     * @return string|null HTML text.
     */
    public function enrol_page_hook(stdClass $instance): ?string {
        global $OUTPUT, $USER, $CFG, $DB, $PAGE;

        $context = context_course::instance($instance->courseid);

        if (is_enrolled($context, $USER, '', true)) {
            return null;
        }
        if (!isloggedin() || isguestuser()) {
            return null;
        }
        if (!has_capability('enrol/trophy:enrolself', $context)) {
            return null;
        }

        if ($instance->status != ENROL_INSTANCE_ENABLED || !$instance->customint6) {
            return $OUTPUT->notification(get_string('cantenrol', 'enrol_trophy'), 'error');
        }

        $course = $DB->get_record('course', ['id' => $instance->courseid], '*', MUST_EXIST);

        $now = time();
        if ($instance->enrolstartdate && $instance->enrolstartdate > $now) {
            $msg = get_string('canntenrolearly', 'enrol_trophy', userdate($instance->enrolstartdate));
            return $OUTPUT->notification($msg, 'error');
        }

        if ($instance->enrolenddate && $instance->enrolenddate < $now) {
            $msg = get_string('canntenrollate', 'enrol_trophy', userdate($instance->enrolenddate));
            return $OUTPUT->notification($msg, 'error');
        }

        if ($instance->customint3 > 0) {
            $count = $DB->count_records('user_enrolments', ['enrolid' => $instance->id]);
            if ($count >= $instance->customint3) {
                return $OUTPUT->notification(get_string('maxenrolledreached', 'enrol_trophy'), 'error');
            }
        }

        if ($instance->customint5) {
            require_once("$CFG->dirroot/enrol/trophy/enrol_form.php");
            $form = new enrol_trophy_enrol_form(null, $instance);
            $instanceid = optional_param('instance', 0, PARAM_INT);
            if ($instance->id == $instanceid) {
                if ($data = $form->get_data()) {
                    $result = $this->enrol_self($instance, $data);
                    if ($result['status']) {
                        redirect(new moodle_url('/course/view.php', ['id' => $instance->courseid]));
                    } else {
                        return $OUTPUT->notification($result['error'], 'error');
                    }
                }
            }

            ob_start();
            $form->display();
            $output = ob_get_clean();
            return $OUTPUT->box($output);
        }

        if (
            optional_param('enrolstart', 0, PARAM_INT)
            && optional_param('instance', 0, PARAM_INT) === (int)$instance->id
            && confirm_sesskey()
        ) {
            $data = new stdClass();
            $data->paywith = optional_param('paywith', 'points', PARAM_ALPHA);
            $result = $this->enrol_self($instance, $data);
            if ($result['status']) {
                redirect(new moodle_url('/course/view.php', ['id' => $instance->courseid]));
            } else {
                return $OUTPUT->notification($result['error'], 'error');
            }
        }

        $costrec = $DB->get_record('enrol_trophy', ['instance' => $instance->id]);
        $eval = enrol_evaluator::evaluate($instance, $course, (int)$USER->id, $costrec);
        $renderer = $PAGE->get_renderer('enrol_trophy');
        $PAGE->requires->js_call_amd('enrol_trophy/trophy', 'init');

        return $OUTPUT->box(
            $renderer->render_enrol_gate(new \enrol_trophy\output\enrol_gate($eval, '', false, true)),
            'generalbox',
            'creditenrol'
        );
    }

    /**
     * Send welcome email to specified user.
     *
     * @param stdClass $instance Enrol instance.
     * @param stdClass $user User record.
     * @return void
     */
    protected function email_welcome_message($instance, $user): void {
        global $CFG;

        if (!empty($CFG->noemailever)) {
            return;
        }

        try {
            if (method_exists($this, 'send_course_welcome_message_to_user')) {
                $this->send_course_welcome_message_to_user(
                    instance: $instance,
                    userid: $user->id,
                    sendoption: (int)$instance->customint4,
                    message: $instance->customtext1 ?? '',
                );
            }
        } catch (\Throwable $e) {
            // Silently ignore mail processor issues on local dev environments.
        }
    }

    /**
     * Run periodic enrolment expirations, inactivity cleanups, and expiry notifications.
     *
     * @param progress_trace $trace Progress tracer.
     * @param int|null $courseid Optional single course ID.
     * @return int Exit status code (0 on success).
     */
    public function sync(progress_trace $trace, $courseid = null) {
        global $DB, $CFG;

        $trace->output('Processing enrol_trophy expirations...');
        $this->process_expirations($trace, $courseid);

        $longtimenosee = (int)$this->get_config('longtimenosee', 0);
        if ($longtimenosee > 0) {
            $cutoff = time() - $longtimenosee;
            $params = ['enrol' => 'trophy', 'cutoff' => $cutoff];
            $coursefilter = '';
            if (!empty($courseid)) {
                $coursefilter = ' AND e.courseid = :courseid';
                $params['courseid'] = (int)$courseid;
            }

            $sql = "SELECT ue.id AS ueid, ue.enrolid, ue.userid, e.courseid
                      FROM {user_enrolments} ue
                      JOIN {enrol} e ON e.id = ue.enrolid
                 LEFT JOIN {user_lastaccess} ul ON ul.userid = ue.userid AND ul.courseid = e.courseid
                     WHERE e.enrol = :enrol
                       {$coursefilter}
                       AND ue.timecreated < :cutoff
                       AND ((ul.timeaccess IS NOT NULL AND ul.timeaccess < :cutoff2)
                            OR (ul.timeaccess IS NULL AND ue.timestart < :cutoff3))";
            $params['cutoff2'] = $cutoff;
            $params['cutoff3'] = $cutoff;

            $inactive = $DB->get_records_sql($sql, $params);
            if (!empty($inactive)) {
                $instanceids = array_values(array_unique(array_map(function ($row) {
                    return (int)$row->enrolid;
                }, $inactive)));
                $instances = $DB->get_records_list('enrol', 'id', $instanceids);
                foreach ($inactive as $row) {
                    $inst = $instances[$row->enrolid] ?? null;
                    if ($inst) {
                        $trace->output("Unenrolling inactive user {$row->userid} from course {$row->courseid}");
                        parent::unenrol_user($inst, $row->userid);
                    }
                }
            }
        }

        if (empty($CFG->noemailever) && $this->get_config('expirynotifyhour') !== false) {
            $this->send_expiry_notifications($trace);
        }

        return 0;
    }

    /**
     * Restore a trophy enrolment instance during course restore.
     *
     * @param restore_enrolments_structure_step $step Restore step.
     * @param stdClass $data Parsed enrol XML data.
     * @param stdClass $course Target course record.
     * @param int $oldid Original enrol ID from backup.
     * @return void
     */
    public function restore_instance(restore_enrolments_structure_step $step, stdClass $data, $course, $oldid) {
        $fields = (array)$data;
        unset($fields['id'], $fields['courseid'], $fields['timecreated'], $fields['timemodified']);
        if (!empty($fields['roleid'])) {
            $mappedrole = $step->get_mappingid('role', $fields['roleid']);
            $fields['roleid'] = $mappedrole ?: (int)$this->get_config('roleid');
        } else {
            $fields['roleid'] = (int)$this->get_config('roleid');
        }

        $instanceid = $this->add_instance($course, $fields);
        $step->set_mapping('enrol', $oldid, $instanceid);
    }

    /**
     * Restore a user enrolment for a restored trophy instance.
     *
     * @param restore_enrolments_structure_step $step Restore step.
     * @param stdClass $data User enrolment data.
     * @param stdClass $instance Target enrol instance record.
     * @param int $userid Mapped target user ID.
     * @param int $oldinstancestatus Original instance status.
     * @return void
     */
    public function restore_user_enrolment(
        restore_enrolments_structure_step $step,
        $data,
        $instance,
        $userid,
        $oldinstancestatus
    ) {
        $this->enrol_user(
            $instance,
            $userid,
            null,
            $data->timestart ?? 0,
            $data->timeend ?? 0,
            $data->status ?? ENROL_USER_ACTIVE
        );
    }

    /**
     * Synchronise user enrolments on login.
     *
     * @param stdClass $user User object.
     * @return void
     */
    public function sync_user_enrolments($user): void {
        // Nothing to sync on login for trophy enrolment.
    }

    /**
     * Get the name of the enrolment plugin.
     *
     * @return string
     */
    public function get_name(): string {
        return 'trophy';
    }

    /**
     * Use the standard enrol_user interface to enrol users.
     *
     * @param stdClass $instance Enrol instance.
     * @param int $userid User ID.
     * @param int|null $roleid Role ID.
     * @param int $timestart Enrolment start timestamp.
     * @param int $timeend Enrolment end timestamp.
     * @param int|null $status Enrolment status.
     * @param bool|null $recovergrades Restore grades.
     * @return void
     */
    public function enrol_user(
        stdClass $instance,
        $userid,
        $roleid = null,
        $timestart = 0,
        $timeend = 0,
        $status = null,
        $recovergrades = null
    ): void {
        parent::enrol_user($instance, $userid, $roleid, $timestart, $timeend, $status, $recovergrades);
    }

    /**
     * Returns edit icons for the page with list of instances.
     *
     * @param stdClass $instance Enrol instance.
     * @return array
     */
    public function get_action_icons(stdClass $instance): array {
        global $OUTPUT;

        if ($instance->enrol !== 'trophy') {
            throw new coding_exception('invalid enrol instance!');
        }
        $context = context_course::instance($instance->courseid);

        $icons = [];

        if (has_capability('enrol/trophy:config', $context)) {
            $editlink = new moodle_url('/enrol/trophy/edit.php', ['courseid' => $instance->courseid, 'id' => $instance->id]);
            $icons[] = $OUTPUT->action_icon(
                $editlink,
                new pix_icon('t/edit', get_string('edit'), 'core', ['class' => 'iconsmall'])
            );
        }

        return $icons;
    }

    /**
     * Returns additional information about enrolment instance.
     *
     * @param stdClass $instance Enrolment instance.
     * @return string Additional information string.
     */
    public function get_instance_name($instance): string {
        global $DB;

        $costrec = $DB->get_record('enrol_trophy', ['instance' => $instance->id]);
        $costmode = $costrec ? enrol_evaluator::normalize_costmode($costrec->costmode) : 'points_only';
        $pointscost = $costrec ? (int)$costrec->creditrequired : 10;
        $medalscost = $costrec ? (int)$costrec->medalrequired : 1;
        $cmode = $costrec ? enrol_evaluator::normalize_consumptionmode($costrec->consumptionmode ?? null) : 'spend';

        $name = get_string('pluginname', 'enrol_trophy');
        if (!empty($instance->name)) {
            $name = $instance->name;
        }

        if ($costmode === 'medal_only') {
            $costlabel = strip_tags(currency_registry::get_display_name('trophy', '', $medalscost));
            $ishold = (enrol_evaluator::resolve_currency_mode($cmode, 'trophy') === enrol_evaluator::MODE_HOLD);
        } else {
            $costlabel = $pointscost . ' ' . get_string('points_label', 'enrol_trophy');
            $ishold = (enrol_evaluator::resolve_currency_mode($cmode, 'points') === enrol_evaluator::MODE_HOLD);
        }

        $suffix = $ishold ? ' - ' . get_string('badge_hold_short', 'enrol_trophy') : '';
        return $name . ' (' . $costlabel . $suffix . ')';
    }

    /**
     * Add elements to the edit instance form.
     *
     * @param stdClass $instance Enrol instance.
     * @param MoodleQuickForm $mform QuickForm object.
     * @param context $context Context.
     * @return bool
     */
    public function edit_instance_form($instance, $mform, $context): bool {
        return true;
    }

    /**
     * Return an array of valid options for the status.
     *
     * @return array
     */
    protected function get_status_options(): array {
        return [
            ENROL_INSTANCE_ENABLED  => get_string('yes'),
            ENROL_INSTANCE_DISABLED => get_string('no'),
        ];
    }

    /**
     * Return required enrolment information that can be added to course overviews.
     *
     * @param stdClass $instance Enrolment instance.
     * @return stdClass Enrolment information object.
     */
    public function get_enrol_info(stdClass $instance): stdClass {
        $info = new stdClass();
        $info->id = $instance->id;
        $info->courseid = $instance->courseid;
        $info->type = $this->get_name();
        $info->name = $this->get_instance_name($instance);
        $info->status = $instance->status;
        $info->cost = 0;
        $info->currency = '';
        $info->guest = false;

        return $info;
    }
}

/**
 * Add nodes to myprofile page.
 *
 * @param \core_user\output\myprofile\tree $tree Tree object.
 * @param stdClass $user User object.
 * @param bool $iscurrentuser True if current logged in user.
 * @param stdClass|null $course Course object.
 * @return bool
 */
function enrol_trophy_myprofile_navigation(\core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course = null): bool {
    if (!enrol_is_enabled('trophy') || isguestuser()) {
        return false;
    }
    if (!$iscurrentuser && !has_capability('moodle/user:viewdetails', context_user::instance($user->id))) {
        return false;
    }

    $url = new moodle_url('/enrol/trophy/wallet.php', ['userid' => $user->id]);
    $node = new \core_user\output\myprofile\node(
        'reports',
        'enrol_trophy_wallet',
        get_string('mywallet', 'enrol_trophy'),
        null,
        $url
    );
    $tree->add_node($node);

    return true;
}

/**
 * Extend course navigation with opt-in Course Leaderboard link.
 *
 * @param navigation_node $navigation Course navigation node.
 * @param stdClass $course Course object.
 * @param context_course $context Course context.
 * @return void
 */
function enrol_trophy_extend_navigation_course(
    navigation_node $navigation,
    stdClass $course,
    context_course $context
): void {
    if (!enrol_is_enabled('trophy')) {
        return;
    }

    if (\enrol_trophy\local\rank_manager::is_leaderboard_enabled()) {
        $rankurl = new moodle_url('/enrol/trophy/ranks.php', ['scope' => 'course', 'id' => $course->id]);
        $navigation->add(
            get_string('course_ranks', 'enrol_trophy'),
            $rankurl,
            navigation_node::TYPE_CUSTOM,
            null,
            'enrol_trophy_ranks',
            new pix_icon('i/stats', '')
        );
    }
}

/**
 * Inject inline Points on completion fields into every activity's modedit.php form.
 *
 * @param moodleform_mod $formwrapper Activity module form wrapper.
 * @param MoodleQuickForm $mform Form instance.
 * @return void
 */
function enrol_trophy_coursemodule_standard_elements($formwrapper, $mform): void {
    if (!enrol_is_enabled('trophy')) {
        return;
    }
    $course = $formwrapper->get_course();
    $cm = $formwrapper->get_coursemodule();
    $context = $cm ? context_module::instance($cm->id) : context_course::instance($course->id);
    if (!has_capability('enrol/trophy:config', $context) && !has_capability('moodle/course:update', $context)) {
        return;
    }

    $cmid = $cm ? (int)$cm->id : 0;

    $mform->addElement('header', 'enrol_trophy_hdr', get_string('activity_rewards_heading', 'enrol_trophy'));

    $mform->addElement('text', 'enrol_trophy_amount', get_string('activity_reward_amount', 'enrol_trophy'));
    $mform->setType('enrol_trophy_amount', PARAM_INT);
    $mform->addHelpButton('enrol_trophy_amount', 'activity_reward_amount', 'enrol_trophy');
    $mform->setDefault('enrol_trophy_amount', 0);

    $mform->addElement('advcheckbox', 'enrol_trophy_requirepass', get_string('rule_requirepass', 'enrol_trophy'));
    $mform->setDefault('enrol_trophy_requirepass', 0);

    if ($cmid > 0) {
        $existing = \enrol_trophy\local\rule_engine::get_cm_rule((int)$course->id, $cmid);
        if ($existing) {
            $cfg = \enrol_trophy\local\rule_engine::decode_config($existing->configjson ?? null);
            $mform->setDefault('enrol_trophy_amount', (int)round((float)$existing->amount));
            $mform->setDefault('enrol_trophy_requirepass', !empty($cfg['requirepass']) ? 1 : 0);
        }
    }
}

/**
 * Persist inline Trophy Points overrides when an activity is created or updated.
 *
 * @param stdClass $data Submitted module form data.
 * @param stdClass $course Course record.
 * @return stdClass
 */
function enrol_trophy_coursemodule_edit_post_actions($data, $course) {
    if (!enrol_is_enabled('trophy')) {
        return $data;
    }
    if (!property_exists($data, 'enrol_trophy_amount') || empty($data->coursemodule)) {
        return $data;
    }

    $points = max(0, (int)($data->enrol_trophy_amount ?? 0));
    $requirepass = !empty($data->enrol_trophy_requirepass);
    $modname = (string)($data->modulename ?? '');
    $activityname = trim((string)($data->name ?? ''));

    \enrol_trophy\local\rule_engine::sync_coursemodule_rule(
        (int)$course->id,
        (int)$data->coursemodule,
        $modname,
        $activityname,
        ($points > 0) ? (float)$points : null,
        'points',
        0,
        $requirepass
    );

    return $data;
}

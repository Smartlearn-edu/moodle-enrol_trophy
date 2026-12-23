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
 * Event observer for trophy enrolment plugin (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_trophy;

use context_course;
use core\event\course_completed;
use core\event\course_module_completion_updated;
use core\message\message;
use core_user;
use enrol_trophy\local\currency_registry;
use enrol_trophy\local\ledger_manager;
use enrol_trophy\local\rule_engine;
use moodle_url;
use stdClass;

/**
 * Event observer class.
 */
class observer {
    /**
     * Triggered when a course is completed by a student.
     *
     * Awards configured Points and/or Trophies atomically into the Global Wallet
     * and sends a unified celebration notification.
     *
     * @param course_completed $event
     * @return void
     */
    public static function course_completed(course_completed $event): void {
        global $DB;

        $courseid = (int)$event->courseid;
        $userid = (int)$event->relateduserid;
        if (!$userid) {
            $userid = (int)$event->userid;
        }

        if (!$courseid || !$userid) {
            return;
        }

        $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
        $courserec = $DB->get_record('enrol_trophy_courses', ['courseid' => $courseid]);

        $givepoints = false;
        $pointreward = 0;
        $givemedal = false;
        $medalreward = 0;

        if ($courserec) {
            if (!empty($courserec->givepoints)) {
                $givepoints = true;
                $pointreward = (int)($courserec->pointreward ?? 0);
            } else if (!empty($courserec->creditreward) && $courserec->creditreward > 0) {
                $givepoints = true;
                $pointreward = (int)$courserec->creditreward;
            }

            if (!empty($courserec->givemedal) && !empty($courserec->medalreward)) {
                $givemedal = true;
                $medalreward = (int)$courserec->medalreward;
            }
        }

        // Fallback: Check active enrol_trophy instance legacy completion reward.
        if (!$givepoints && !$givemedal) {
            $sql = "SELECT et.id, et.creditreward
                      FROM {enrol_trophy} et
                      JOIN {enrol} e ON e.id = et.instance
                     WHERE e.courseid = :courseid
                       AND e.status = :status
                       AND et.creditreward > 0";
            $instance = $DB->get_record_sql($sql, ['courseid' => $courseid, 'status' => ENROL_INSTANCE_ENABLED], IGNORE_MULTIPLE);
            if ($instance && (int)$instance->creditreward > 0) {
                $givepoints = true;
                $pointreward = (int)$instance->creditreward;
            }
        }

        $user = $DB->get_record('user', ['id' => $userid], '*', IGNORE_MISSING);
        if (!$user) {
            return;
        }

        if ($givepoints || $givemedal) {
            $existingrewards = $DB->get_records('enrol_trophy_rewards', [
                'courseid' => $courseid,
                'userid'   => $userid,
                'ruleid'   => 0,
                'cyclekey' => 'once',
            ], '', 'id, rewardtype');
            $already = [];
            foreach ($existingrewards as $ex) {
                $already[$ex->rewardtype] = true;
            }

            $pending = [];
            if ($givepoints && $pointreward > 0 && empty($already['points'])) {
                $pending[] = [
                    'rewardtype'   => 'points',
                    'currencytype' => 'points',
                    'credits'      => (float)$pointreward,
                ];
            }

            if ($givemedal && $medalreward > 0 && empty($already['medal'])) {
                $pending[] = [
                    'rewardtype'   => 'medal',
                    'currencytype' => 'trophy',
                    'credits'      => (float)$medalreward,
                ];
            }

            if (!empty($pending)) {
                $awarded = ledger_manager::grant_course_rewards($userid, $courseid, $pending);
                if (!empty($awarded)) {
                    $coursecontext = context_course::instance($courseid);
                    foreach ($awarded as $item) {
                        \enrol_trophy\event\reward_awarded::create([
                            'context'       => $coursecontext,
                            'objectid'      => $item->rewardid,
                            'relateduserid' => $userid,
                            'other'         => [
                                'currencytype' => $item->currencytype,
                                'categoryid'   => 0,
                                'amount'       => $item->amount,
                            ],
                        ])->trigger();
                    }

                    self::send_celebration_notification($user, $course, $awarded);
                }
            }
        }
    }

    /**
     * Triggered when an activity completion state updates.
     *
     * @param course_module_completion_updated $event
     * @return void
     */
    public static function course_module_completion_updated(course_module_completion_updated $event): void {
        global $DB;

        $courseid = (int)$event->courseid;
        $userid = (int)($event->relateduserid ?: $event->userid);
        $cmid = (int)$event->contextinstanceid;
        if (!$courseid || !$userid || !$cmid) {
            return;
        }

        $other = is_array($event->other) ? $event->other : [];
        if (isset($other['completionstate'])) {
            $state = (int)$other['completionstate'];
        } else {
            $state = (int)$DB->get_field('course_modules_completion', 'completionstate', ['id' => $event->objectid]);
        }

        rule_engine::evaluate_activity_completion($courseid, $userid, $cmid, $state, (int)($event->timecreated ?: time()));
    }

    /**
     * Send 1 unified celebration notification/email (single reward or Points + Trophy digest).
     *
     * @param stdClass $user Recipient user record.
     * @param stdClass $course Completed course record.
     * @param array $awarded List of awarded grant objects.
     * @return void
     */
    private static function send_celebration_notification(stdClass $user, stdClass $course, array $awarded): void {
        $coursename = format_string($course->fullname);

        $message = new message();
        $message->component = 'enrol_trophy';
        $message->name = 'course_completion_reward';
        $message->userfrom = core_user::get_noreply_user();
        $message->userto = $user;
        $message->contexturl = new moodle_url('/course/view.php', ['id' => $course->id]);
        $message->contexturlname = $course->fullname;
        $message->courseid = $course->id;

        if (count($awarded) === 1) {
            $item = reset($awarded);
            $a = new stdClass();
            $a->user = fullname($user);
            $a->course = $coursename;
            $a->category = $item->categoryname;

            if ($item->rewardtype === 'points') {
                $a->credits = (string)(int)$item->amount;
                $a->balance = (string)(int)$item->newbalance;
                $message->subject = get_string('rewardnotification_subject', 'enrol_trophy', $a);
                $message->fullmessage = get_string('rewardnotification_body', 'enrol_trophy', $a);
                $message->smallmessage = get_string('rewardnotification_small', 'enrol_trophy', $a);
            } else {
                $a->medal = currency_registry::get_display_name('trophy', '', $item->amount, false);
                $a->balance = currency_registry::get_display_name('trophy', '', $item->newbalance, false);
                $message->subject = get_string('rewardmedalnotification_subject', 'enrol_trophy', $a);
                $message->fullmessage = get_string('rewardmedalnotification_body', 'enrol_trophy', $a);
                $message->smallmessage = get_string('rewardmedalnotification_small', 'enrol_trophy', $a);
            }
        } else {
            $lines = [];
            $shortparts = [];
            foreach ($awarded as $item) {
                if ($item->rewardtype === 'points') {
                    $earned = (int)$item->amount . ' ' . currency_registry::get_label('points', $item->amount);
                    $bal = (int)$item->newbalance . ' ' . currency_registry::get_label('points', $item->newbalance);
                } else {
                    $earned = currency_registry::get_display_name('trophy', '', $item->amount, false);
                    $bal = currency_registry::get_display_name('trophy', '', $item->newbalance, false);
                }
                $lines[] = "- **+{$earned}** ({$item->categoryname} — " .
                    get_string('yourbalance', 'enrol_trophy') . " {$bal})";
                $shortparts[] = "+{$earned}";
            }

            $a = (object)[
                'user'      => fullname($user),
                'course'    => $coursename,
                'summary'   => implode(', ', $shortparts),
                'breakdown' => implode("\n", $lines),
            ];
            $message->subject = get_string('rewarddigestnotification_subject', 'enrol_trophy', $a);
            $message->fullmessage = get_string('rewarddigestnotification_body', 'enrol_trophy', $a);
            $message->smallmessage = get_string('rewarddigestnotification_small', 'enrol_trophy', $a);
        }

        $message->fullmessageformat = FORMAT_MARKDOWN;
        $message->fullmessagehtml = markdown_to_html($message->fullmessage);

        message_send($message);
    }
}

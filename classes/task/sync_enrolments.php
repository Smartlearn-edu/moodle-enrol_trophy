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

namespace enrol_trophy\task;

use core\task\scheduled_task;
use text_progress_trace;

/**
 * Scheduled task to process trophy enrolment expirations and inactivity unenrolments.
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_enrolments extends scheduled_task {
    /**
     * Get task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_sync_enrolments', 'enrol_trophy');
    }

    /**
     * Execute scheduled enrolment lifecycle sync.
     *
     * @return void
     */
    public function execute(): void {
        if (!enrol_is_enabled('trophy')) {
            return;
        }
        $plugin = enrol_get_plugin('trophy');
        if ($plugin && method_exists($plugin, 'sync')) {
            $trace = new text_progress_trace();
            $plugin->sync($trace);
            $trace->finished();
        }
    }
}

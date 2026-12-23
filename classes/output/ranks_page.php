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

namespace enrol_trophy\output;

use enrol_trophy\local\rank_manager;
use moodle_url;
use renderable;
use renderer_base;
use stdClass;
use templatable;

/**
 * Renderable for the Course Leaderboard page (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ranks_page implements renderable, templatable {
    /** @var int Course ID. */
    private int $courseid;

    /** @var int Current viewer user ID. */
    private int $userid;

    /**
     * Constructor.
     *
     * @param int $courseid Course ID.
     * @param int $userid Current user ID.
     */
    public function __construct(int $courseid, int $userid) {
        $this->courseid = $courseid;
        $this->userid = $userid;
    }

    /**
     * Export context for Mustache rendering.
     *
     * @param renderer_base $output Renderer.
     * @return stdClass
     */
    public function export_for_template(renderer_base $output): stdClass {
        $course = get_course($this->courseid);
        $scopetitle = format_string($course->fullname);
        $rows = rank_manager::get_course_leaderboard((int)$course->id, 0, 50);

        foreach ($rows as $row) {
            $row->iscurrentuser = ($row->userid === $this->userid);
        }

        $myrank = rank_manager::get_user_rank_in_rows($rows, $this->userid);
        $mylevel = rank_manager::get_user_level($this->userid);

        return (object)[
            'courseid'    => (int)$course->id,
            'scopetitle'  => $scopetitle,
            'courseurl'   => (new moodle_url('/course/view.php', ['id' => (int)$course->id]))->out(false),
            'walleturl'   => (new moodle_url('/enrol/trophy/wallet.php'))->out(false),
            'hasrows'     => !empty($rows),
            'rows'        => $rows,
            'hasmyrank'   => ($myrank !== null),
            'myrank'      => $myrank ? $myrank->rank : 0,
            'myxp'        => $myrank ? $myrank->xp : $mylevel->xp,
            'mylevel'     => $mylevel->level,
            'myleveltitle' => $mylevel->title,
        ];
    }
}

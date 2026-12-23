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

use plugin_renderer_base;

/**
 * Renderer for enrol_trophy output renderables (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class renderer extends plugin_renderer_base {
    /**
     * Render the enrolment gating panel.
     *
     * @param enrol_gate $page Renderable object.
     * @return string Rendered HTML.
     */
    public function render_enrol_gate(enrol_gate $page): string {
        return $this->render_from_template('enrol_trophy/enrol_gate', $page->export_for_template($this));
    }

    /**
     * Render the student wallet and personal transaction ledger dashboard.
     *
     * @param wallet_dashboard $page Renderable object.
     * @return string Rendered HTML.
     */
    public function render_wallet_dashboard(wallet_dashboard $page): string {
        return $this->render_from_template('enrol_trophy/wallet_dashboard', $page->export_for_template($this));
    }

    /**
     * Render the admin user balance management dashboard.
     *
     * @param manage_users $page Renderable object.
     * @return string Rendered HTML.
     */
    public function render_manage_users(manage_users $page): string {
        return $this->render_from_template('enrol_trophy/manage_users', $page->export_for_template($this));
    }

    /**
     * Render the Course Leaderboard page.
     *
     * @param ranks_page $page Renderable object.
     * @return string Rendered HTML.
     */
    public function render_ranks_page(ranks_page $page): string {
        return $this->render_from_template('enrol_trophy/ranks_page', $page->export_for_template($this));
    }

    /**
     * Render the admin-only Trophy Pro showcase page.
     *
     * @param pro_page $page Renderable object.
     * @return string Rendered HTML.
     */
    public function render_pro_page(pro_page $page): string {
        return $this->render_from_template('enrol_trophy/pro_page', $page->export_for_template($this));
    }
}

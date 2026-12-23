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
 * Native ES module for admin bulk user selection controls.
 *
 * @module     enrol_trophy/manage_bulk
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {boolean} Guard ensuring delegated listener is registered only once. */
let initialized = false;

/**
 * Set checked state for all user checkboxes inside management tables.
 *
 * @param {boolean} checked Target checked state.
 */
const toggleUserCheckboxes = (checked) => {
    document
        .querySelectorAll('#trophy-users input[type="checkbox"], #credit-users input[type="checkbox"]')
        .forEach((checkbox) => {
            checkbox.checked = checked;
        });
};

/**
 * Initialize bulk user selection controls.
 */
export const init = () => {
    if (initialized) {
        return;
    }
    initialized = true;

    document.addEventListener('click', (event) => {
        if (event.target.closest('#select-all-users')) {
            event.preventDefault();
            toggleUserCheckboxes(true);
        } else if (event.target.closest('#select-none-users')) {
            event.preventDefault();
            toggleUserCheckboxes(false);
        }
    });
};

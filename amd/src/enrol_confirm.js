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
 * Native ES module for student dual-mechanic (Spend vs. Hold) enrolment confirmation modal.
 *
 * @module     enrol_trophy/enrol_confirm
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {getStrings} from 'core/str';

/** @type {boolean} Guard ensuring delegated listener is registered only once. */
let initialized = false;

/**
 * Handle delegated click events on trophy enrolment buttons.
 *
 * @param {MouseEvent} event Click event.
 */
const handleEnrolClick = async(event) => {
    const button = event.target.closest('.trophyenrol-button, .creditenrol-button');
    if (!button || button.dataset.confirmed === '1') {
        return;
    }

    const instanceid = parseInt(button.dataset.instanceid || '0', 10);
    const costlabel = button.dataset.costlabel || '';
    const consumptionmode = button.dataset.consumptionmode || 'spend';
    const creditcost = parseFloat(button.dataset.creditcost || '0');
    const currentcredits = parseFloat(button.dataset.currentcredits || '0');

    if (button.dataset.creditcost !== undefined && currentcredits < creditcost) {
        event.preventDefault();
        try {
            const [title, message, okBtn] = await getStrings([
                {key: 'insufficientbalance', component: 'enrol_trophy'},
                {
                    key: 'insufficientbalancedetail',
                    component: 'enrol_trophy',
                    param: {required: creditcost, available: currentcredits},
                },
                {key: 'ok', component: 'core'},
            ]);
            await Notification.alert(title, message, okBtn);
        } catch (err) {
            Notification.exception(err);
        }
        return;
    }

    if (instanceid > 0 && costlabel !== '') {
        event.preventDefault();
        const messageKey = consumptionmode === 'hold' ? 'confirmenrolmenthold' : 'confirmenrolmentspend';
        let strings;
        try {
            strings = await getStrings([
                {key: 'confirmenrolment', component: 'enrol_trophy'},
                {key: messageKey, component: 'enrol_trophy', param: costlabel},
                {key: 'enrol', component: 'core_enrol'},
            ]);
        } catch (err) {
            Notification.exception(err);
            return;
        }

        const [title, message, enrolBtn] = strings;
        try {
            await Notification.saveCancelPromise(title, message, enrolBtn);
            const form = button.closest('form');
            if (form) {
                button.dataset.confirmed = '1';
                form.submit();
            }
        } catch {
            // User cancelled the enrolment confirmation dialog.
        }
    }
};

/**
 * Initialize confirmation listener for enrolment triggers.
 */
export const init = () => {
    if (initialized) {
        return;
    }
    initialized = true;
    document.addEventListener('click', handleEnrolClick);
};

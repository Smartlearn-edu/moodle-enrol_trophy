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
 * Trophy enrolment plugin settings (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('enrolments', new admin_category(
        'enrol_trophy_category',
        get_string('pluginname', 'enrol_trophy')
    ));

    $general = new admin_settingpage(
        'enrolsettingstrophy',
        get_string('settings_general', 'enrol_trophy')
    );

    if ($ADMIN->fulltree) {
        // General settings.
        $general->add(new admin_setting_heading(
            'enrol_trophy_settings',
            get_string('creditsystem_settings', 'enrol_trophy'),
            ''
        ));

        // Trophy profile field.
        $general->add(new admin_setting_configtext(
            'enrol_trophy/trophyfieldname',
            get_string('creditfieldname', 'enrol_trophy'),
            get_string('creditfieldname_desc', 'enrol_trophy'),
            'my_trophy',
            PARAM_ALPHANUMEXT
        ));

        // Insufficient credits notification.
        $general->add(new admin_setting_configtextarea(
            'enrol_trophy/notificationtext',
            get_string('notificationtext', 'enrol_trophy'),
            get_string('notificationtext_desc', 'enrol_trophy'),
            get_string('defaultnotification', 'enrol_trophy')
        ));

        // Standard enrolment defaults.
        $general->add(new admin_setting_heading(
            'enrol_trophy_defaults',
            get_string('enrolinstancedefaults', 'admin'),
            get_string('enrolinstancedefaults_desc', 'admin')
        ));

        $options = [
            ENROL_INSTANCE_ENABLED  => get_string('yes'),
            ENROL_INSTANCE_DISABLED => get_string('no'),
        ];
        $general->add(new admin_setting_configselect(
            'enrol_trophy/status',
            get_string('status', 'enrol_trophy'),
            get_string('status_desc', 'enrol_trophy'),
            ENROL_INSTANCE_DISABLED,
            $options
        ));

        $options = [1 => get_string('yes'), 0 => get_string('no')];
        $general->add(new admin_setting_configselect(
            'enrol_trophy/newenrols',
            get_string('newenrols', 'enrol_trophy'),
            get_string('newenrols_desc', 'enrol_trophy'),
            1,
            $options
        ));

        if (!during_initial_install()) {
            $options = get_default_enrol_roles(context_system::instance());
            $student = get_archetype_roles('student');
            $student = reset($student);
            $general->add(new admin_setting_configselect(
                'enrol_trophy/roleid',
                get_string('defaultrole', 'enrol_trophy'),
                get_string('defaultrole_desc', 'enrol_trophy'),
                $student->id,
                $options
            ));
        }

        $general->add(new admin_setting_configduration(
            'enrol_trophy/enrolperiod',
            get_string('enrolperiod', 'enrol_trophy'),
            get_string('enrolperiod_desc', 'enrol_trophy'),
            0
        ));

        $options = [
            0 => get_string('no'),
            1 => get_string('expirynotifyenroller', 'enrol_trophy'),
            2 => get_string('expirynotifyall', 'enrol_trophy'),
        ];
        $general->add(new admin_setting_configselect(
            'enrol_trophy/expirynotify',
            get_string('expirynotify', 'enrol_trophy'),
            get_string('expirynotify_help', 'enrol_trophy'),
            0,
            $options
        ));

        $general->add(new admin_setting_configduration(
            'enrol_trophy/expirythreshold',
            get_string('expirythreshold', 'core_enrol'),
            get_string('expirythreshold_help', 'core_enrol'),
            86400,
            86400
        ));

        $options = [
            0 => get_string('never'),
            1800 * 3600 * 24 => get_string('numdays', '', 1800),
            1000 * 3600 * 24 => get_string('numdays', '', 1000),
            365 * 3600 * 24 => get_string('numdays', '', 365),
            180 * 3600 * 24 => get_string('numdays', '', 180),
            150 * 3600 * 24 => get_string('numdays', '', 150),
            120 * 3600 * 24 => get_string('numdays', '', 120),
            90 * 3600 * 24 => get_string('numdays', '', 90),
            60 * 3600 * 24 => get_string('numdays', '', 60),
            30 * 3600 * 24 => get_string('numdays', '', 30),
            14 * 3600 * 24 => get_string('numdays', '', 14),
            7 * 3600 * 24 => get_string('numdays', '', 7),
        ];
        $general->add(new admin_setting_configselect(
            'enrol_trophy/longtimenosee',
            get_string('longtimenosee', 'enrol_trophy'),
            get_string('longtimenosee_help', 'enrol_trophy'),
            0,
            $options
        ));

        $general->add(new admin_setting_configtext(
            'enrol_trophy/maxenrolled',
            get_string('maxenrolled', 'enrol_trophy'),
            get_string('maxenrolled_help', 'enrol_trophy'),
            0,
            PARAM_INT
        ));

        $general->add(new admin_setting_configcheckbox(
            'enrol_trophy/sendcoursewelcomemessage',
            get_string('sendcoursewelcomemessage', 'enrol_trophy'),
            get_string('sendcoursewelcomemessage_help', 'enrol_trophy'),
            1
        ));

        $options = [
            0 => get_string('no'),
            1 => get_string('yes'),
        ];
        $general->add(new admin_setting_configselect(
            'enrol_trophy/passwordreq',
            get_string('requirepassword', 'enrol_trophy'),
            get_string('requirepassword_desc', 'enrol_trophy'),
            0,
            $options
        ));

        $consumptionoptions = [
            'auto'  => get_string('consumptionmode_auto', 'enrol_trophy'),
            'spend' => get_string('consumptionmode_spend', 'enrol_trophy'),
            'hold'  => get_string('consumptionmode_hold', 'enrol_trophy'),
        ];
        $general->add(new admin_setting_configselect(
            'enrol_trophy/default_consumptionmode',
            get_string('default_consumptionmode', 'enrol_trophy'),
            get_string('default_consumptionmode_desc', 'enrol_trophy'),
            'auto',
            $consumptionoptions
        ));

        $expiryoptions = [
            ENROL_EXT_REMOVED_KEEP           => get_string('extremovedkeep', 'enrol'),
            ENROL_EXT_REMOVED_SUSPEND        => get_string('extremovedsuspend', 'enrol'),
            ENROL_EXT_REMOVED_SUSPENDNOROLES => get_string('extremovedsuspendnoroles', 'enrol'),
            ENROL_EXT_REMOVED_UNENROL        => get_string('extremovedunenrol', 'enrol'),
        ];
        $general->add(new admin_setting_configselect(
            'enrol_trophy/expiredaction',
            get_string('expiredaction', 'enrol_trophy'),
            get_string('expiredaction_help', 'enrol_trophy'),
            ENROL_EXT_REMOVED_SUSPENDNOROLES,
            $expiryoptions
        ));

        $hourchoices = [];
        for ($i = 0; $i < 24; $i++) {
            $hourchoices[$i] = $i;
        }
        $general->add(new admin_setting_configselect(
            'enrol_trophy/expirynotifyhour',
            get_string('expirynotifyhour', 'core_enrol'),
            '',
            6,
            $hourchoices
        ));

        // Engagement & Discovery toggles.
        $general->add(new admin_setting_heading(
            'enrol_trophy/engagement_heading',
            get_string('engagement_heading', 'enrol_trophy'),
            get_string('engagement_heading_desc', 'enrol_trophy')
        ));

        $general->add(new admin_setting_configcheckbox(
            'enrol_trophy/enable_leaderboard',
            get_string('enable_leaderboard', 'enrol_trophy'),
            get_string('enable_leaderboard_desc', 'enrol_trophy'),
            0
        ));

        $general->add(new admin_setting_configcheckbox(
            'enrol_trophy/enable_how_to_earn',
            get_string('enable_how_to_earn', 'enrol_trophy'),
            get_string('enable_how_to_earn_desc', 'enrol_trophy'),
            1
        ));
    }

    $ADMIN->add('enrol_trophy_category', $general);

    $ADMIN->add('enrol_trophy_category', new admin_externalpage(
        'enroltrophymanage',
        get_string('creditmanagement', 'enrol_trophy'),
        new moodle_url('/enrol/trophy/manage.php'),
        'moodle/user:update'
    ));

    $ADMIN->add('enrol_trophy_category', new admin_externalpage(
        'enrol_trophy_pro',
        '⭐ ' . get_string('pro_menu_item', 'enrol_trophy'),
        new moodle_url('/enrol/trophy/pro.php'),
        'moodle/site:config'
    ));

    // Prevent Moodle core enrol plugininfo from double-adding $settings directly under 'enrolments'.
    $settings = null;
} else if (has_capability('moodle/user:update', context_system::instance())) {
    $ADMIN->add('enrolments', new admin_externalpage(
        'enroltrophymanage',
        get_string('creditmanagement', 'enrol_trophy'),
        new moodle_url('/enrol/trophy/manage.php'),
        'moodle/user:update'
    ));
    $settings = null;
}

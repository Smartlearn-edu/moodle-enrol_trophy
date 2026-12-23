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
 * Trophy enrollment plugin upgrade script (Free Community Edition).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Ensure the immutable double-entry ledger table exists.
 *
 * @param database_manager $dbman Database manager instance.
 * @return void
 */
function enrol_trophy_ensure_ledger_table(database_manager $dbman): void {
    $ledgertable = new xmldb_table('enrol_trophy_ledger');
    if ($dbman->table_exists($ledgertable)) {
        return;
    }

    $ledgertable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
    $ledgertable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
    $ledgertable->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $ledgertable->add_field('currencytype', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
    $ledgertable->add_field('delta', XMLDB_TYPE_NUMBER, '12, 2', null, XMLDB_NOTNULL, null, '0.00');
    $ledgertable->add_field('balanceafter', XMLDB_TYPE_NUMBER, '12, 2', null, XMLDB_NOTNULL, null, '0.00');
    $ledgertable->add_field('action', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, null);
    $ledgertable->add_field('component', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'enrol_trophy');
    $ledgertable->add_field('referenceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $ledgertable->add_field('actorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $ledgertable->add_field('reason', XMLDB_TYPE_CHAR, '255', null, null, null, null);
    $ledgertable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

    $ledgertable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $ledgertable->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

    $ledgertable->add_index('userid_timecreated', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timecreated']);
    $ledgertable->add_index('cat_currency_time', XMLDB_INDEX_NOTUNIQUE, ['categoryid', 'currencytype', 'timecreated']);
    $ledgertable->add_index('action_ref', XMLDB_INDEX_NOTUNIQUE, ['action', 'referenceid']);

    $dbman->create_table($ledgertable);
}

/**
 * Ensure the per-activity earning rules table exists.
 *
 * @param database_manager $dbman Database manager instance.
 * @return void
 */
function enrol_trophy_ensure_rules_table(database_manager $dbman): void {
    $rulestable = new xmldb_table('enrol_trophy_rules');
    if ($dbman->table_exists($rulestable)) {
        return;
    }

    $rulestable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
    $rulestable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
    $rulestable->add_field('name', XMLDB_TYPE_CHAR, '150', null, XMLDB_NOTNULL, null, null);
    $rulestable->add_field('triggertype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'activity_complete');
    $rulestable->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $rulestable->add_field('currencytype', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'points');
    $rulestable->add_field('amount', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0.00');
    $rulestable->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $rulestable->add_field('recurrencemode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'once');
    $rulestable->add_field('cooldownseconds', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $rulestable->add_field('maxgrants', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
    $rulestable->add_field('configjson', XMLDB_TYPE_TEXT, null, null, null, null, null);
    $rulestable->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
    $rulestable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $rulestable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

    $rulestable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $rulestable->add_key('courseid', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);

    $rulestable->add_index('course_trigger_enabled', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'triggertype', 'enabled']);
    $rulestable->add_index('cmid_enabled', XMLDB_INDEX_NOTUNIQUE, ['cmid', 'enabled']);

    $dbman->create_table($rulestable);
}

/**
 * Upgrade script for the trophy enrollment plugin.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool Success status.
 */
function xmldb_enrol_trophy_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2023100100) {
        $table = new xmldb_table('enrol_trophy');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('instance', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('creditrequired', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, 0.00);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('instance', XMLDB_KEY_FOREIGN, ['instance'], 'enrol', ['id']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2023100100, 'enrol', 'trophy');
    }

    if ($oldversion < 2025010100) {
        upgrade_plugin_savepoint(true, 2025010100, 'enrol', 'trophy');
    }

    if ($oldversion < 2025010101) {
        global $CFG;
        require_once($CFG->dirroot . '/enrol/trophy/locallib.php');

        $trophyfieldname = get_config('enrol_trophy', 'trophyfieldname');
        if (empty($trophyfieldname)) {
            $trophyfieldname = 'my_trophy';
        }

        enrol_trophy_ensure_profile_field($trophyfieldname);

        upgrade_plugin_savepoint(true, 2025010101, 'enrol', 'trophy');
    }

    if ($oldversion < 2025010102) {
        $table = new xmldb_table('enrol_trophy');
        $field = new xmldb_field('creditreward', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, 0.00, 'creditrequired');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $rewardstable = new xmldb_table('enrol_trophy_rewards');
        $rewardstable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $rewardstable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $rewardstable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $rewardstable->add_field('credits', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, 0.00);
        $rewardstable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);

        $rewardstable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $rewardstable->add_key('courseid', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $rewardstable->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $rewardstable->add_key('course_user_unique', XMLDB_KEY_UNIQUE, ['courseid', 'userid']);

        if (!$dbman->table_exists($rewardstable)) {
            $dbman->create_table($rewardstable);
        }

        upgrade_plugin_savepoint(true, 2025010102, 'enrol', 'trophy');
    }

    if ($oldversion < 2025010103) {
        $coursestable = new xmldb_table('enrol_trophy_courses');
        $coursestable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $coursestable->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $coursestable->add_field('creditreward', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, 0.00);

        $coursestable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $coursestable->add_key('courseid', XMLDB_KEY_FOREIGN_UNIQUE, ['courseid'], 'course', ['id']);

        if (!$dbman->table_exists($coursestable)) {
            $dbman->create_table($coursestable);
        }

        upgrade_plugin_savepoint(true, 2025010103, 'enrol', 'trophy');
    }

    if ($oldversion < 2025010104) {
        $balancestable = new xmldb_table('enrol_trophy_balances');
        $balancestable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $balancestable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $balancestable->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);
        $balancestable->add_field('balance', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, 0.00);
        $balancestable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0);

        $balancestable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $balancestable->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $balancestable->add_key('user_category_unique', XMLDB_KEY_UNIQUE, ['userid', 'categoryid']);

        if (!$dbman->table_exists($balancestable)) {
            $dbman->create_table($balancestable);
        }

        $rewardstable = new xmldb_table('enrol_trophy_rewards');
        $catfield = new xmldb_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'userid');
        if (!$dbman->field_exists($rewardstable, $catfield)) {
            $dbman->add_field($rewardstable, $catfield);
        }

        // Migrate legacy profile field credits to global balance (categoryid = 0) without N+1 queries.
        $trophyfieldname = get_config('enrol_trophy', 'trophyfieldname');
        if (empty($trophyfieldname)) {
            $trophyfieldname = 'my_trophy';
        }
        $fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => $trophyfieldname]);
        if ($fieldid) {
            $userrecords = $DB->get_records('user_info_data', ['fieldid' => $fieldid], '', 'id, userid, data');
            $candidates = [];
            foreach ($userrecords as $record) {
                if (is_numeric($record->data) && (float)$record->data > 0) {
                    $candidates[(int)$record->userid] = (float)$record->data;
                }
            }

            if (!empty($candidates)) {
                [$insql, $inparams] = $DB->get_in_or_equal(array_keys($candidates), SQL_PARAMS_NAMED, 'uid');
                $existinguserids = array_flip(
                    $DB->get_fieldset_select('enrol_trophy_balances', 'userid', "categoryid = 0 AND userid $insql", $inparams)
                );

                $now = time();
                $inserts = [];
                foreach ($candidates as $uid => $credits) {
                    if (!isset($existinguserids[$uid])) {
                        $newbalance = new stdClass();
                        $newbalance->userid = $uid;
                        $newbalance->categoryid = 0;
                        $newbalance->balance = $credits;
                        $newbalance->timemodified = $now;
                        $inserts[] = $newbalance;
                    }
                }

                if (!empty($inserts)) {
                    $DB->insert_records('enrol_trophy_balances', $inserts);
                }
            }
        }

        upgrade_plugin_savepoint(true, 2025010104, 'enrol', 'trophy');
    }

    if ($oldversion < 2025010105) {
        $coursestable = new xmldb_table('enrol_trophy_courses');
        $rewardcatfield = new xmldb_field(
            'rewardcategoryid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            0,
            'creditreward'
        );
        if (!$dbman->field_exists($coursestable, $rewardcatfield)) {
            $dbman->add_field($coursestable, $rewardcatfield);
        }

        upgrade_plugin_savepoint(true, 2025010105, 'enrol', 'trophy');
    }

    if ($oldversion < 2025010106) {
        $balancestable = new xmldb_table('enrol_trophy_balances');
        $currencyfield = new xmldb_field(
            'currencytype',
            XMLDB_TYPE_CHAR,
            '20',
            null,
            XMLDB_NOTNULL,
            null,
            'points',
            'categoryid'
        );
        if (!$dbman->field_exists($balancestable, $currencyfield)) {
            $dbman->add_field($balancestable, $currencyfield);
        }

        $oldkey = new xmldb_key('user_category_unique', XMLDB_KEY_UNIQUE, ['userid', 'categoryid']);
        if ($dbman->find_key_name($balancestable, $oldkey)) {
            $dbman->drop_key($balancestable, $oldkey);
        }
        $newkey = new xmldb_key('user_cat_currency_unique', XMLDB_KEY_UNIQUE, ['userid', 'categoryid', 'currencytype']);
        if (!$dbman->find_key_name($balancestable, $newkey)) {
            $dbman->add_key($balancestable, $newkey);
        }

        $coursestable = new xmldb_table('enrol_trophy_courses');
        $coursefields = [
            new xmldb_field('givepoints', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, 0, 'courseid'),
            new xmldb_field('pointreward', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'givepoints'),
            new xmldb_field('pointcategoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'pointreward'),
            new xmldb_field('givemedal', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, 0, 'pointcategoryid'),
            new xmldb_field('medalreward', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'givemedal'),
            new xmldb_field('medalcategoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'medalreward'),
            new xmldb_field('medaltype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'trophy', 'medalcategoryid'),
        ];
        foreach ($coursefields as $field) {
            if (!$dbman->field_exists($coursestable, $field)) {
                $dbman->add_field($coursestable, $field);
            }
        }

        $DB->execute("UPDATE {enrol_trophy_courses}
                         SET givepoints = 1,
                             pointreward = creditreward,
                             pointcategoryid = rewardcategoryid
                       WHERE creditreward > 0");

        $credittable = new xmldb_table('enrol_trophy');
        $creditfields = [
            new xmldb_field('costmode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'points_only', 'instance'),
            new xmldb_field('medalrequired', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'creditrequired'),
            new xmldb_field('medaltype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'trophy', 'medalrequired'),
        ];
        foreach ($creditfields as $field) {
            if (!$dbman->field_exists($credittable, $field)) {
                $dbman->add_field($credittable, $field);
            }
        }

        $rewardstable = new xmldb_table('enrol_trophy_rewards');
        $rewardfields = [
            new xmldb_field('rewardtype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'points', 'categoryid'),
            new xmldb_field('medaltype', XMLDB_TYPE_CHAR, '30', null, null, null, null, 'rewardtype'),
        ];
        foreach ($rewardfields as $field) {
            if (!$dbman->field_exists($rewardstable, $field)) {
                $dbman->add_field($rewardstable, $field);
            }
        }

        $oldrewardkey = new xmldb_key('course_user_unique', XMLDB_KEY_UNIQUE, ['courseid', 'userid']);
        if ($dbman->find_key_name($rewardstable, $oldrewardkey)) {
            $dbman->drop_key($rewardstable, $oldrewardkey);
        }
        $newrewardkey = new xmldb_key('course_user_reward_unique', XMLDB_KEY_UNIQUE, ['courseid', 'userid', 'rewardtype']);
        if (!$dbman->find_key_name($rewardstable, $newrewardkey)) {
            $dbman->add_key($rewardstable, $newrewardkey);
        }

        upgrade_plugin_savepoint(true, 2025010106, 'enrol', 'trophy');
    }

    if ($oldversion < 2025010109) {
        $balancestable = new xmldb_table('enrol_trophy_balances');
        $balancefield = new xmldb_field('balance', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0.00', 'currencytype');
        if ($dbman->field_exists($balancestable, $balancefield)) {
            $dbman->change_field_type($balancestable, $balancefield);
        }

        $rewardstable = new xmldb_table('enrol_trophy_rewards');
        $creditsfield = new xmldb_field('credits', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0.00', 'medaltype');
        if ($dbman->field_exists($rewardstable, $creditsfield)) {
            $dbman->change_field_type($rewardstable, $creditsfield);
        }

        $credittable = new xmldb_table('enrol_trophy');
        $costmodefield = new xmldb_field('costmode', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'points_only', 'instance');
        if ($dbman->field_exists($credittable, $costmodefield)) {
            $dbman->change_field_precision($credittable, $costmodefield);
        }

        upgrade_plugin_savepoint(true, 2025010109, 'enrol', 'trophy');
    }

    if ($oldversion < 2026082601) {
        upgrade_plugin_savepoint(true, 2026082601, 'enrol', 'trophy');
    }

    if ($oldversion < 2026091401) {
        $DB->execute("UPDATE {enrol_trophy} SET costmode = 'points_only' WHERE costmode = 'points' OR costmode IS NULL OR costmode = ''");
        $DB->execute("UPDATE {enrol_trophy} SET costmode = 'medal_only' WHERE costmode = 'medal'");
        upgrade_plugin_savepoint(true, 2026091401, 'enrol', 'trophy');
    }

    if ($oldversion < 2026112301) {
        $legacyreqpw = get_config('enrol_trophy', 'requirepassword');
        if ($legacyreqpw !== false && get_config('enrol_trophy', 'passwordreq') === false) {
            set_config('passwordreq', $legacyreqpw, 'enrol_trophy');
        }

        upgrade_plugin_savepoint(true, 2026112301, 'enrol', 'trophy');
    }

    if ($oldversion < 2026112801) {
        $credittable = new xmldb_table('enrol_trophy');
        $consumptionfield = new xmldb_field(
            'consumptionmode',
            XMLDB_TYPE_CHAR,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            'spend',
            'medaltype'
        );
        if (!$dbman->field_exists($credittable, $consumptionfield)) {
            $dbman->add_field($credittable, $consumptionfield);
        }

        $balancestable = new xmldb_table('enrol_trophy_balances');
        $currencykey = new xmldb_key('user_cat_currency_unique', XMLDB_KEY_UNIQUE, ['userid', 'categoryid', 'currencytype']);
        $currencyfield = new xmldb_field('currencytype', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'points', 'categoryid');
        if ($dbman->field_exists($balancestable, $currencyfield)) {
            if ($dbman->find_key_name($balancestable, $currencykey)) {
                $dbman->drop_key($balancestable, $currencykey);
            }
            $dbman->change_field_precision($balancestable, $currencyfield);
            $dbman->add_key($balancestable, $currencykey);
        }

        enrol_trophy_ensure_ledger_table($dbman);

        upgrade_plugin_savepoint(true, 2026112801, 'enrol', 'trophy');
    }

    if ($oldversion < 2026121201) {
        $rewardstable = new xmldb_table('enrol_trophy_rewards');
        $cyclefield = new xmldb_field('cyclekey', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'once', 'credits');
        $ruleidfield = new xmldb_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'cyclekey');
        $oldkey = new xmldb_key('course_user_reward_unique', XMLDB_KEY_UNIQUE, ['courseid', 'userid', 'rewardtype']);
        $newkey = new xmldb_key(
            'course_user_reward_unique',
            XMLDB_KEY_UNIQUE,
            ['courseid', 'userid', 'rewardtype', 'cyclekey', 'ruleid']
        );
        $ruleindex = new xmldb_index('rule_user_time', XMLDB_INDEX_NOTUNIQUE, ['ruleid', 'userid', 'timecreated']);

        if (!$dbman->field_exists($rewardstable, $cyclefield)) {
            $dbman->add_field($rewardstable, $cyclefield);
        }
        if (!$dbman->field_exists($rewardstable, $ruleidfield)) {
            $dbman->add_field($rewardstable, $ruleidfield);
        }
        if ($dbman->find_key_name($rewardstable, $oldkey)) {
            $dbman->drop_key($rewardstable, $oldkey);
        }
        if (!$dbman->find_key_name($rewardstable, $newkey)) {
            $dbman->add_key($rewardstable, $newkey);
        }
        if (!$dbman->index_exists($rewardstable, $ruleindex)) {
            $dbman->add_index($rewardstable, $ruleindex);
        }

        enrol_trophy_ensure_rules_table($dbman);

        upgrade_plugin_savepoint(true, 2026121201, 'enrol', 'trophy');
    }

    if ($oldversion < 2026122301) {
        // 1. Ensure enrol_trophy core Free columns & normalize legacy costmode values.
        $credittable = new xmldb_table('enrol_trophy');
        $enrolfields = [
            new xmldb_field('costmode', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'points_only', 'instance'),
            new xmldb_field('medalrequired', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'creditrequired'),
            new xmldb_field('medaltype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'trophy', 'medalrequired'),
            new xmldb_field('consumptionmode', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'spend', 'medaltype'),
        ];
        foreach ($enrolfields as $field) {
            if (!$dbman->field_exists($credittable, $field)) {
                $dbman->add_field($credittable, $field);
            }
        }
        $DB->execute("UPDATE {enrol_trophy} SET costmode = 'points_only' WHERE costmode = 'points' OR costmode IS NULL OR costmode = ''");
        $DB->execute("UPDATE {enrol_trophy} SET costmode = 'medal_only' WHERE costmode = 'medal'");

        // 2. Ensure enrol_trophy_courses core Free columns.
        $coursestable = new xmldb_table('enrol_trophy_courses');
        $coursefields = [
            new xmldb_field('givepoints', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, 0, 'courseid'),
            new xmldb_field('pointreward', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'givepoints'),
            new xmldb_field('pointcategoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'pointreward'),
            new xmldb_field('givemedal', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, 0, 'pointcategoryid'),
            new xmldb_field('medalreward', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'givemedal'),
            new xmldb_field('medalcategoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0, 'medalreward'),
            new xmldb_field('medaltype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'trophy', 'medalcategoryid'),
        ];
        foreach ($coursefields as $field) {
            if (!$dbman->field_exists($coursestable, $field)) {
                $dbman->add_field($coursestable, $field);
            }
        }

        // 3. Ensure enrol_trophy_rewards Free columns, unique key, and index.
        $rewardstable = new xmldb_table('enrol_trophy_rewards');
        $medaltypefield = new xmldb_field('medaltype', XMLDB_TYPE_CHAR, '50', null, null, null, null, 'rewardtype');
        if (!$dbman->field_exists($rewardstable, $medaltypefield)) {
            $dbman->add_field($rewardstable, $medaltypefield);
        } else {
            $dbman->change_field_precision($rewardstable, $medaltypefield);
        }

        $cyclefield = new xmldb_field('cyclekey', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'once', 'credits');
        if (!$dbman->field_exists($rewardstable, $cyclefield)) {
            $dbman->add_field($rewardstable, $cyclefield);
        }

        $ruleidfield = new xmldb_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'cyclekey');
        if (!$dbman->field_exists($rewardstable, $ruleidfield)) {
            $dbman->add_field($rewardstable, $ruleidfield);
        }

        $legacykey1 = new xmldb_key('course_user_unique', XMLDB_KEY_UNIQUE, ['courseid', 'userid']);
        if ($dbman->find_key_name($rewardstable, $legacykey1)) {
            $dbman->drop_key($rewardstable, $legacykey1);
        }
        $legacykey2 = new xmldb_key('course_user_reward_unique', XMLDB_KEY_UNIQUE, ['courseid', 'userid', 'rewardtype']);
        if ($dbman->find_key_name($rewardstable, $legacykey2)) {
            $dbman->drop_key($rewardstable, $legacykey2);
        }
        $newkey = new xmldb_key(
            'course_user_reward_unique',
            XMLDB_KEY_UNIQUE,
            ['courseid', 'userid', 'rewardtype', 'cyclekey', 'ruleid']
        );
        if (!$dbman->find_key_name($rewardstable, $newkey)) {
            $dbman->add_key($rewardstable, $newkey);
        }
        $ruleindex = new xmldb_index('rule_user_time', XMLDB_INDEX_NOTUNIQUE, ['ruleid', 'userid', 'timecreated']);
        if (!$dbman->index_exists($rewardstable, $ruleindex)) {
            $dbman->add_index($rewardstable, $ruleindex);
        }

        // 4. Ensure enrol_trophy_balances.currencytype is CHAR(50).
        $balancestable = new xmldb_table('enrol_trophy_balances');
        $currencykey = new xmldb_key('user_cat_currency_unique', XMLDB_KEY_UNIQUE, ['userid', 'categoryid', 'currencytype']);
        $currencyfield = new xmldb_field('currencytype', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'points', 'categoryid');
        if ($dbman->field_exists($balancestable, $currencyfield)) {
            if ($dbman->find_key_name($balancestable, $currencykey)) {
                $dbman->drop_key($balancestable, $currencykey);
            }
            $dbman->change_field_precision($balancestable, $currencyfield);
            $dbman->add_key($balancestable, $currencykey);
        }

        // 5. Ensure enrol_trophy_ledger and enrol_trophy_rules exist.
        enrol_trophy_ensure_ledger_table($dbman);
        enrol_trophy_ensure_rules_table($dbman);

        upgrade_plugin_savepoint(true, 2026122301, 'enrol', 'trophy');
    }

    if ($oldversion < 2026122304) {
        // Add "My Rewards & Trophies" link to Moodle's top-right user menu dropdown if not already present.
        $item = 'mywallet,enrol_trophy|/enrol/trophy/wallet.php';
        $existing = (string)get_config('core', 'customusermenuitems');
        if (strpos($existing, '/enrol/trophy/wallet.php') === false) {
            $updated = trim($existing) === '' ? $item : (rtrim($existing) . "\n" . $item);
            set_config('customusermenuitems', $updated);
        }

        upgrade_plugin_savepoint(true, 2026122304, 'enrol', 'trophy');
    }

    return true;
}

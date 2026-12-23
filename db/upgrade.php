<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Upgrade steps for quizaccess_seb_autologin.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion The version we are upgrading from.
 * @return bool
 */
function xmldb_quizaccess_seb_autologin_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026121300) {
        // Sites coming from the ETH Zurich 1.x releases have the settings table without the portal column.
        // Some forks never created the table at all, so make sure it exists first.
        $table = new xmldb_table('quizaccess_seb_autologin');
        if (!$dbman->table_exists($table)) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'quizaccess_seb_autologin');
        }

        $field = new xmldb_field(
            'sebautologinportal',
            XMLDB_TYPE_INTEGER,
            '2',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'sebautologinenabled'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Keys minted by 1.x were valid for 15 minutes and are not usable by the new endpoints.
        $DB->delete_records('user_private_key', ['script' => 'quizaccess_seb_autologin']);

        upgrade_plugin_savepoint(true, 2026121300, 'quizaccess', 'seb_autologin');
    }

    if ($oldversion < 2026122300) {
        // The first defaults were too short for SEB on Windows, which opens the link up to three times while it
        // starts. Replace them where they were stored unchanged, and keep every value an administrator chose.
        $defaults = [
            'redeemgrace' => ['10', '300'],
            'launchkeylifetime' => ['60', '900'],
            'portalkeylifetime' => ['60', '300'],
        ];
        foreach ($defaults as $name => [$old, $new]) {
            if ((string)get_config('quizaccess_seb_autologin', $name) === $old) {
                set_config($name, $new, 'quizaccess_seb_autologin');
            }
        }

        upgrade_plugin_savepoint(true, 2026122300, 'quizaccess', 'seb_autologin');
    }

    return true;
}

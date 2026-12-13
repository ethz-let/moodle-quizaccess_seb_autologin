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
 * Uninstall cleanup for quizaccess_seb_autologin.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove launch keys, the portal service account, its role and its tokens.
 *
 * Core drops the plugin table, its settings, the service definition and the capability itself.
 *
 * @return bool
 */
function xmldb_quizaccess_seb_autologin_uninstall() {
    global $DB;

    $DB->delete_records('user_private_key', ['script' => \quizaccess_seb_autologin\local\key_manager::SCRIPT]);
    \quizaccess_seb_autologin\local\portal_setup::remove_all();

    return true;
}

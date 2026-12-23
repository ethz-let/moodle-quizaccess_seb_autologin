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
 * Privacy provider of quizaccess_seb_autologin.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use quizaccess_seb_autologin\local\key_manager;

/**
 * Privacy provider.
 *
 * The plugin table only holds quiz settings. Personal data exists only as short-lived launch keys in the
 * core user_private_key table, and as user identifiers in the launch URLs returned to the exam portal.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the data.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_subsystem_link('core_userkey', [], 'privacy:metadata:core_userkey');
        $collection->add_external_location_link('examportal', [
            'userid' => 'privacy:metadata:examportal:userid',
            'key' => 'privacy:metadata:examportal:key',
        ], 'privacy:metadata:examportal');
        return $collection;
    }

    /**
     * Contexts with data of the user: the user context when launch keys exist.
     *
     * @param int $userid The user.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {user_private_key} k
                  JOIN {context} ctx ON ctx.instanceid = k.userid AND ctx.contextlevel = :contextlevel
                 WHERE k.userid = :userid AND k.script = :script";
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_USER,
            'userid' => $userid,
            'script' => key_manager::SCRIPT,
        ]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist The list to fill.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \core\context\user) {
            \core_userkey\privacy\provider::get_user_contexts_with_script($userlist, $context, key_manager::SCRIPT);
        }
    }

    /**
     * Export the launch keys of the user.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && $context->instanceid == $contextlist->get_user()->id) {
                \core_userkey\privacy\provider::export_userkeys($context, [], key_manager::SCRIPT);
            }
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \core\context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\core\context $context) {
        if ($context->contextlevel == CONTEXT_USER) {
            \core_userkey\privacy\provider::delete_userkeys(key_manager::SCRIPT, $context->instanceid);
        }
    }

    /**
     * Delete the data of one user.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER && $context->instanceid == $contextlist->get_user()->id) {
                \core_userkey\privacy\provider::delete_userkeys(key_manager::SCRIPT, $context->instanceid);
            }
        }
    }

    /**
     * Delete the data of several users in a context.
     *
     * @param approved_userlist $userlist Approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \core\context\user && in_array($context->instanceid, $userlist->get_userids())) {
            \core_userkey\privacy\provider::delete_userkeys(key_manager::SCRIPT, $context->instanceid);
        }
    }
}

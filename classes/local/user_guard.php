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
 * Checks that decide whether a user may be signed in with a key.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/authlib.php');

use stdClass;

/**
 * Checks that decide whether a user may be signed in with an auto-login key.
 */
final class user_guard {
    /**
     * Whether the user holds rights that must never be reachable through a key.
     *
     * Site administrators, holders of moodle/site:config and portal service accounts always have to sign in
     * themselves, so a leaked key can never escalate privileges.
     *
     * @param int $userid The user.
     * @return bool
     */
    public static function is_privileged(int $userid): bool {
        $system = \core\context\system::instance();
        return is_siteadmin($userid)
            || has_capability('moodle/site:config', $system, $userid)
            || has_capability('quizaccess/seb_autologin:generateconfig', $system, $userid);
    }

    /**
     * Make sure the account can sign in at all.
     *
     * @param stdClass $user A full user record.
     * @throws \core\exception\moodle_exception error:usernotactive
     */
    public static function require_active(stdClass $user): void {
        if (
            !empty($user->deleted) || !empty($user->suspended) || isguestuser($user)
                || $user->auth === 'nologin' || !is_enabled_auth($user->auth)
                || empty($user->confirmed) || login_is_lockedout($user)
        ) {
            throw new \core\exception\moodle_exception('error:usernotactive', 'quizaccess_seb_autologin');
        }
    }

    /**
     * Make sure the user can be signed in with a key for this quiz.
     *
     * @param stdClass $user A full user record.
     * @param stdClass $cm The quiz course module.
     * @throws \core\exception\moodle_exception error:usernotactive, error:privileged or error:noquizaccess
     */
    public static function require_eligible(stdClass $user, stdClass $cm): void {
        self::require_active($user);

        $userid = (int)$user->id;
        if (self::is_privileged($userid)) {
            throw new \core\exception\moodle_exception('error:privileged', 'quizaccess_seb_autologin');
        }

        $context = \core\context\module::instance((int)$cm->id);
        if (
            !can_access_course(get_course((int)$cm->course), $userid, '', true)
                || !has_capability('mod/quiz:attempt', $context, $userid)
                || !\core_availability\info_module::is_user_visible((int)$cm->id, $userid, true)
        ) {
            throw new \core\exception\moodle_exception('error:noquizaccess', 'quizaccess_seb_autologin');
        }

        self::require_allowed_role($userid, $context);
    }

    /**
     * Apply the allowed and denied role settings.
     *
     * Roles are taken from the quiz context and its parents, so a role assigned at course or category
     * level counts too.
     *
     * @param int $userid The user.
     * @param \core\context\module $context Quiz context.
     * @throws \core\exception\moodle_exception error:rolenotallowed
     */
    public static function require_allowed_role(int $userid, \core\context\module $context): void {
        $allowed = settings::allowed_roles();
        $denied = settings::denied_roles();
        if (!$allowed && !$denied) {
            return;
        }

        $roleids = array_map(static fn($ra): int => (int)$ra->roleid, get_user_roles($context, $userid, true));
        if ($denied && array_intersect($roleids, $denied)) {
            throw new \core\exception\moodle_exception('error:rolenotallowed', 'quizaccess_seb_autologin');
        }
        if ($allowed && !array_intersect($roleids, $allowed)) {
            throw new \core\exception\moodle_exception('error:rolenotallowed', 'quizaccess_seb_autologin');
        }
    }
}

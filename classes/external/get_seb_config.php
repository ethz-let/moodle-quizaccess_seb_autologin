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
 * Web service: SEB launch for a student, requested by an exam portal (mode 2).
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use core_external\external_warnings;
use quizaccess_seb_autologin\event\portal_launch_created;
use quizaccess_seb_autologin\local\key_manager;
use quizaccess_seb_autologin\local\launch_urls;
use quizaccess_seb_autologin\local\quiz_state;
use quizaccess_seb_autologin\local\refusal;
use quizaccess_seb_autologin\local\seb_config_builder;
use quizaccess_seb_autologin\local\settings;
use quizaccess_seb_autologin\local\user_guard;

/**
 * Web service called server to server by an exam portal once it has authenticated the student.
 *
 * It mints a short-lived key and returns two ways to hand it to Safe Exam Browser: a seb(s):// launch link
 * that keeps the quiz Config Key intact, and a configuration file whose startURL carries the key.
 */
class get_seb_config extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id of the quiz'),
            'username' => new external_value(
                PARAM_RAW_TRIMMED,
                'Identifier of the student, matched against the user field chosen in the plugin settings'
            ),
            'ipaddress' => new external_value(
                PARAM_RAW_TRIMMED,
                'IP address of the student browser as seen by the portal; empty for none',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Mint the key and build the launch data.
     *
     * @param int $cmid Quiz course module id.
     * @param string $username Student identifier.
     * @param string $ipaddress Student IP address, or empty.
     * @return array
     */
    public static function execute(int $cmid, string $username, string $ipaddress = ''): array {
        global $USER;

        [
            'cmid' => $cmid,
            'username' => $username,
            'ipaddress' => $ipaddress,
        ] = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'username' => $username,
            'ipaddress' => $ipaddress,
        ]);

        // The service account is not enrolled anywhere: validate the system context and check the
        // capability in the module context, so a role can also be scoped to a category.
        self::validate_context(\core\context\system::instance());

        if (!settings::portal_enabled()) {
            throw new \core\exception\moodle_exception('error:portaldisabled', 'quizaccess_seb_autologin');
        }

        $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
        $context = \core\context\module::instance((int)$cm->id);
        require_capability('quizaccess/seb_autologin:generateconfig', $context);

        if (!launch_urls::is_secure()) {
            // The key could not be redeemed: autologin.php refuses to sign anyone in without https.
            throw new \core\exception\moodle_exception('error:httpsrequired', 'quizaccess_seb_autologin');
        }

        $state = quiz_state::load((int)$cm->instance);
        if (!$state->portal_available()) {
            throw new \core\exception\moodle_exception('error:portalnotenabled', 'quizaccess_seb_autologin');
        }

        if ($ipaddress !== '' && filter_var($ipaddress, FILTER_VALIDATE_IP) === false) {
            throw new \core\exception\invalid_parameter_exception('ipaddress is not a valid IP address');
        }

        $user = self::require_student($username, $cm, $context);
        $userid = (int)$user->id;

        $delivery = settings::portal_delivery();
        $wantlink = $delivery !== settings::DELIVERY_CONFIG && $state->serves_config();
        $wantconfig = $delivery !== settings::DELIVERY_LINK;
        if (!$wantlink && !$wantconfig) {
            // Only the launch link is allowed, and this quiz has no configuration Moodle could serve.
            $error = new \core\exception\moodle_exception('error:nodelivery', 'quizaccess_seb_autologin');
            refusal::fail($error, $context, $userid, 'portal');
        }

        $iprestriction = ($ipaddress !== '' && settings::bind_portal_ip()) ? $ipaddress : null;
        $minted = key_manager::mint($userid, (int)$cm->id, settings::portal_lifetime(), $iprestriction);

        $warnings = [];
        $launchurl = '';
        if ($wantlink) {
            $launchurl = launch_urls::seb_link((int)$cm->id, $userid, $minted->key);
        } else if ($delivery !== settings::DELIVERY_CONFIG) {
            $warnings[] = self::warning('launchurl', (int)$cm->id, 'nolaunchurl');
        }

        $sebxml = $wantconfig ? self::build_config($state, (int)$cm->id, $userid, $minted->key, $warnings) : null;

        portal_launch_created::create([
            'context' => $context,
            'userid' => (int)$USER->id,
            'relateduserid' => $userid,
            'other' => ['ipbound' => $iprestriction !== null, 'hasconfig' => $sebxml !== null],
        ])->trigger();

        return [
            'sebxml' => $sebxml ?? '',
            'launchurl' => $launchurl,
            'expiresat' => $minted->validuntil,
            'warnings' => $warnings,
        ];
    }

    /**
     * Find the student and make sure the key may be minted for them; refusals are logged.
     *
     * @param string $username Identifier sent by the portal.
     * @param \stdClass $cm Quiz course module.
     * @param \core\context\module $context Quiz context.
     * @return \stdClass Full user record.
     */
    private static function require_student(string $username, \stdClass $cm, \core\context\module $context): \stdClass {
        $user = self::find_user($username);
        try {
            if (!$user) {
                throw new \core\exception\moodle_exception('error:usernotfound', 'quizaccess_seb_autologin');
            }
            user_guard::require_eligible($user, $cm);
        } catch (\core\exception\moodle_exception $e) {
            refusal::fail($e, $context, $user ? (int)$user->id : null, 'portal');
        }
        return $user;
    }

    /**
     * Build the per-student configuration file and add the matching warnings.
     *
     * @param quiz_state $state Quiz state.
     * @param int $cmid Quiz course module id.
     * @param int $userid The student.
     * @param string $key The minted key.
     * @param array $warnings Warnings, extended in place.
     * @return string|null Plist XML, or null when the configuration cannot be built.
     */
    private static function build_config(quiz_state $state, int $cmid, int $userid, string $key, array &$warnings): ?string {
        $sebxml = seb_config_builder::build($state->quizid, $state->sebmode, launch_urls::start_url($cmid, $userid, $key));
        if ($sebxml === null) {
            $warnings[] = self::warning('sebxml', $cmid, 'configunreadable');
        } else if ($state->serves_config()) {
            // SEB hashes the whole file, so the per-student startURL changes the Config Key.
            $warnings[] = self::warning('sebxml', $cmid, 'configkeychanged');
        }
        return $sebxml;
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'sebxml' => new external_value(
                PARAM_RAW,
                'SEB configuration (plist XML) whose startURL signs the student in; empty when not available'
            ),
            'launchurl' => new external_value(
                PARAM_RAW,
                'seb:// or sebs:// link that signs the student in and loads the quiz configuration from Moodle; ' .
                'empty when the quiz uses the SEB client configuration'
            ),
            'expiresat' => new external_value(PARAM_INT, 'Time when the key expires'),
            'warnings' => new external_warnings(),
        ]);
    }

    /**
     * Find the student by the configured user field.
     *
     * @param string $identifier Value sent by the portal.
     * @return \stdClass|null Full user record, or null when no single user matches.
     */
    private static function find_user(string $identifier): ?\stdClass {
        global $CFG, $DB;

        if ($identifier === '') {
            return null;
        }
        $field = settings::portal_user_field();
        // Usernames are stored in lower case and identity providers send addresses in any case; ID numbers are
        // compared as they are.
        $ignorecase = $field !== 'idnumber';
        $normalise = static fn(string $value): string => $ignorecase ? \core_text::strtolower($value) : $value;

        $users = $DB->get_records_select(
            'user',
            $DB->sql_equal($field, ':value', !$ignorecase) . ' AND mnethostid = :mnethostid AND deleted = 0',
            ['value' => $identifier, 'mnethostid' => $CFG->mnet_localhost_id]
        );
        // Some database collations treat "muller" and "müller" as equal. Signing in the wrong person is the worst
        // possible outcome here, so the match is decided in PHP.
        $users = array_filter(
            $users,
            static fn(\stdClass $user): bool => $normalise($user->{$field}) === $normalise($identifier)
        );
        if (count($users) !== 1) {
            return null;
        }
        return reset($users);
    }

    /**
     * Build a warning entry.
     *
     * @param string $item Returned field the warning is about.
     * @param int $cmid Quiz course module id.
     * @param string $code Warning code, also the language string suffix.
     * @return array
     */
    private static function warning(string $item, int $cmid, string $code): array {
        return [
            'item' => $item,
            'itemid' => $cmid,
            'warningcode' => $code,
            'message' => get_string('warning:' . $code, 'quizaccess_seb_autologin'),
        ];
    }
}

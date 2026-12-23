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
 * Creates and maintains the exam portal service account.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

use stdClass;

/**
 * Creates and maintains the exam portal service account: user, role, service authorisation and token.
 *
 * Everything this class creates is recorded in the plugin config, so it can be shown, repaired and removed
 * again on uninstall without touching accounts the administrator made by hand.
 */
final class portal_setup {
    /** Short name of the external service declared in db/services.php. */
    public const SERVICE = 'quizaccess_seb_autologin_portal';

    /** Short name of the role created for the service account. */
    public const ROLE = 'quizaccess_seb_autologin_portal';

    /** Default username of the service account. */
    public const USERNAME = 'seb_portal_api';

    /**
     * The external service record.
     *
     * @return stdClass|null
     */
    public static function get_service(): ?stdClass {
        global $DB;
        return $DB->get_record('external_services', ['shortname' => self::SERVICE]) ?: null;
    }

    /**
     * The service account created by this plugin.
     *
     * @return stdClass|null
     */
    public static function get_user(): ?stdClass {
        global $DB;
        $userid = (int)get_config('quizaccess_seb_autologin', 'portaluserid');
        if (!$userid) {
            return null;
        }
        return $DB->get_record('user', ['id' => $userid, 'deleted' => 0]) ?: null;
    }

    /**
     * The role created by this plugin.
     *
     * @return stdClass|null
     */
    public static function get_role(): ?stdClass {
        global $DB;
        return $DB->get_record('role', ['shortname' => self::ROLE]) ?: null;
    }

    /**
     * Current state, for the setup page.
     *
     * @return stdClass
     */
    public static function status(): stdClass {
        global $CFG, $DB;

        $service = self::get_service();
        $user = self::get_user();
        $role = self::get_role();
        $protocols = empty($CFG->webserviceprotocols) ? [] : explode(',', $CFG->webserviceprotocols);
        $system = \core\context\system::instance();

        $status = (object)[
            'webservices' => !empty($CFG->enablewebservices),
            'rest' => in_array('rest', $protocols, true),
            'authwebservice' => is_enabled_auth('webservice'),
            'portalenabled' => settings::portal_enabled(),
            'service' => $service,
            'serviceenabled' => $service && !empty($service->enabled),
            'user' => $user,
            'role' => $role,
            'roleassigned' => false,
            'authorised' => null,
            'tokens' => [],
        ];

        if ($user && $role) {
            $status->roleassigned = $DB->record_exists(
                'role_assignments',
                ['roleid' => $role->id, 'userid' => $user->id, 'contextid' => $system->id]
            );
        }
        if ($user && $service) {
            $status->authorised = $DB->get_record(
                'external_services_users',
                ['externalserviceid' => $service->id, 'userid' => $user->id]
            ) ?: null;
            $status->tokens = array_values($DB->get_records(
                'external_tokens',
                ['externalserviceid' => $service->id, 'userid' => $user->id, 'tokentype' => EXTERNAL_TOKEN_PERMANENT],
                'timecreated DESC',
                'id, token, iprestriction, validuntil, lastaccess, timecreated'
            ));
        }
        return $status;
    }

    /**
     * Whether every part of the setup is in place.
     *
     * @param stdClass $status From {@see status()}.
     * @return bool
     */
    public static function is_complete(stdClass $status): bool {
        return $status->webservices && $status->rest && $status->authwebservice && $status->portalenabled && $status->serviceenabled
            && $status->user && $status->roleassigned && $status->authorised && !empty($status->tokens);
    }

    /**
     * Create or repair everything the portal needs.
     *
     * @param string $iprestriction Addresses the portal calls from, empty for any.
     * @return string|null A new token, or null when a token already existed.
     */
    public static function setup(string $iprestriction): ?string {
        global $CFG, $DB;

        $service = self::get_service();
        if (!$service) {
            // The service is created by the upgrade from db/services.php.
            throw new \core\exception\moodle_exception('error:servicemissing', 'quizaccess_seb_autologin');
        }

        // Web services and the REST protocol.
        if (empty($CFG->enablewebservices)) {
            set_config('enablewebservices', 1);
        }
        $protocols = empty($CFG->webserviceprotocols) ? [] : explode(',', $CFG->webserviceprotocols);
        if (!in_array('rest', $protocols, true)) {
            $protocols[] = 'rest';
            set_config('webserviceprotocols', implode(',', $protocols));
        }
        set_config('portalenabled', 1, 'quizaccess_seb_autologin');

        // Newer Moodle releases refuse tokens of accounts whose authentication plugin is disabled.
        if (!is_enabled_auth('webservice')) {
            \core\plugininfo\auth::enable_plugin('webservice', 1);
        }

        $system = \core\context\system::instance();
        $user = self::get_user() ?? self::create_user();
        $role = self::ensure_role();

        if (!$DB->record_exists('role_assignments', ['roleid' => $role->id, 'userid' => $user->id, 'contextid' => $system->id])) {
            role_assign($role->id, $user->id, $system->id);
        }

        if (empty($service->enabled)) {
            $DB->set_field('external_services', 'enabled', 1, ['id' => $service->id]);
            $service->enabled = 1;
        }

        $authorised = $DB->get_record('external_services_users', ['externalserviceid' => $service->id, 'userid' => $user->id]);
        if (!$authorised) {
            $DB->insert_record('external_services_users', (object)[
                'externalserviceid' => $service->id,
                'userid' => $user->id,
                'iprestriction' => $iprestriction !== '' ? $iprestriction : null,
                'validuntil' => null,
                'timecreated' => time(),
            ]);
        } else {
            $DB->set_field(
                'external_services_users',
                'iprestriction',
                $iprestriction !== '' ? $iprestriction : null,
                ['id' => $authorised->id]
            );
        }

        // Existing tokens carry their own restriction, which has to follow the account or the portal is locked out.
        $DB->set_field(
            'external_tokens',
            'iprestriction',
            $iprestriction !== '' ? $iprestriction : null,
            ['externalserviceid' => $service->id, 'userid' => $user->id, 'tokentype' => EXTERNAL_TOKEN_PERMANENT]
        );

        $token = null;
        if (
            !$DB->record_exists('external_tokens', ['externalserviceid' => $service->id, 'userid' => $user->id,
                'tokentype' => EXTERNAL_TOKEN_PERMANENT])
        ) {
            $token = self::create_token($service, (int)$user->id, $iprestriction);
        }

        \quizaccess_seb_autologin\event\portal_setup_changed::create([
            'context' => $system,
            'other' => ['action' => 'setup'],
        ])->trigger();

        return $token;
    }

    /**
     * Replace the tokens of the service account with a new one.
     *
     * @param string $iprestriction Addresses the portal calls from, empty for any.
     * @return string The new token.
     */
    public static function regenerate_token(string $iprestriction): string {
        global $DB;

        $service = self::get_service();
        $user = self::get_user();
        if (!$service || !$user) {
            throw new \core\exception\moodle_exception('error:setupincomplete', 'quizaccess_seb_autologin');
        }
        self::delete_tokens();
        $DB->set_field(
            'external_services_users',
            'iprestriction',
            $iprestriction !== '' ? $iprestriction : null,
            ['externalserviceid' => $service->id, 'userid' => $user->id]
        );
        $token = self::create_token($service, (int)$user->id, $iprestriction);

        \quizaccess_seb_autologin\event\portal_setup_changed::create([
            'context' => \core\context\system::instance(),
            'other' => ['action' => 'tokenregenerated'],
        ])->trigger();

        return $token;
    }

    /**
     * Revoke every token of the service account. The account itself stays, without access.
     */
    public static function revoke_tokens(): void {
        self::delete_tokens();

        \quizaccess_seb_autologin\event\portal_setup_changed::create([
            'context' => \core\context\system::instance(),
            'other' => ['action' => 'tokensrevoked'],
        ])->trigger();
    }

    /**
     * Remove the tokens, the service account and the role (used on uninstall).
     */
    public static function remove_all(): void {
        self::delete_tokens();
        if ($user = self::get_user()) {
            delete_user($user);
        }
        if ($role = self::get_role()) {
            delete_role($role->id);
        }
        unset_config('portaluserid', 'quizaccess_seb_autologin');
    }

    /**
     * Delete the permanent tokens of the service account for this service.
     */
    private static function delete_tokens(): void {
        global $DB;
        $service = self::get_service();
        $user = self::get_user();
        if ($service && $user) {
            $DB->delete_records('external_tokens', ['externalserviceid' => $service->id, 'userid' => $user->id]);
        }
    }

    /**
     * Create the service account.
     *
     * @return stdClass The user record.
     */
    private static function create_user(): stdClass {
        global $CFG, $DB;

        $username = self::USERNAME;
        $suffix = 1;
        while ($DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id])) {
            $username = self::USERNAME . '_' . (++$suffix);
        }

        $user = (object)[
            'username' => $username,
            'auth' => 'webservice',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            // Never used: the account authenticates with its token only.
            'password' => random_string(32) . 'aA1!',
            'firstname' => get_string('portaluserfirstname', 'quizaccess_seb_autologin'),
            'lastname' => get_string('portaluserlastname', 'quizaccess_seb_autologin'),
            'email' => $username . '@invalid.invalid',
            'emailstop' => 1,
            'description' => get_string('portaluserdescription', 'quizaccess_seb_autologin'),
        ];

        if (method_exists(\core\user::class, 'create_user')) {
            // Moodle 5.3 and later.
            $userid = \core\user::create_user($user, true, true);
        } else {
            require_once($CFG->dirroot . '/user/lib.php');
            $userid = user_create_user($user, true, true);
        }
        set_config('portaluserid', $userid, 'quizaccess_seb_autologin');

        return $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
    }

    /**
     * Create the role with the minimum capabilities, or restore them on an existing role.
     *
     * @return stdClass The role record.
     */
    private static function ensure_role(): stdClass {
        $system = \core\context\system::instance();
        $role = self::get_role();
        if (!$role) {
            $roleid = create_role(
                get_string('portalrolename', 'quizaccess_seb_autologin'),
                self::ROLE,
                get_string('portalroledescription', 'quizaccess_seb_autologin')
            );
            set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
            $role = self::get_role();
        }
        foreach (['quizaccess/seb_autologin:generateconfig', 'webservice/rest:use'] as $capability) {
            assign_capability($capability, CAP_ALLOW, $role->id, $system->id, true);
        }
        $system->mark_dirty();
        return $role;
    }

    /**
     * Create a permanent token.
     *
     * @param stdClass $service External service record.
     * @param int $userid Service account.
     * @param string $iprestriction Addresses the token is valid from, empty for any.
     * @return string The token.
     */
    private static function create_token(stdClass $service, int $userid, string $iprestriction): string {
        return \core_external\util::generate_token(
            EXTERNAL_TOKEN_PERMANENT,
            $service,
            $userid,
            \core\context\system::instance(),
            0,
            $iprestriction,
            get_string('portaltokenname', 'quizaccess_seb_autologin')
        );
    }
}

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
 * Typed access to the plugin settings.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

/**
 * Typed access to the plugin settings, with the defaults used when a setting was never saved.
 */
final class settings {
    /** Portal delivery: launch link and configuration file. */
    public const DELIVERY_BOTH = 'both';

    /** Portal delivery: launch link only. */
    public const DELIVERY_LINK = 'link';

    /** Portal delivery: configuration file only. */
    public const DELIVERY_CONFIG = 'config';

    /** Default lifetime of a key minted from the quiz page, in seconds. */
    public const DEFAULT_LAUNCH_LIFETIME = 900;

    /** Default lifetime of a key minted for an exam portal, in seconds. */
    public const DEFAULT_PORTAL_LIFETIME = 300;

    /** Default time a used key can be presented again, in seconds. */
    public const DEFAULT_REDEEM_GRACE = 300;

    /** Default delay of the hand-over page, in seconds. */
    public const DEFAULT_REDIRECT_DELAY = 5;

    /** Default time the launch button stays in the starting state, in seconds. */
    public const DEFAULT_RELAUNCH_COOLDOWN = 10;

    /** Lifetimes are clamped to this range, in seconds. */
    public const MIN_LIFETIME = 10;

    /** Upper bound for key lifetimes, in seconds. */
    public const MAX_LIFETIME = 900;

    /**
     * Read one plugin setting.
     *
     * @param string $name Setting name.
     * @return mixed The stored value, or false when unset.
     */
    private static function get(string $name) {
        return get_config('quizaccess_seb_autologin', $name);
    }

    /**
     * Whether the plugin is switched on for the whole site.
     *
     * @return bool
     */
    public static function enabled(): bool {
        $value = self::get('enabled');
        return $value === false || !empty($value);
    }

    /**
     * Whether exam portals may request launches (mode 2).
     *
     * @return bool
     */
    public static function portal_enabled(): bool {
        return self::enabled() && !empty(self::get('portalenabled'));
    }

    /**
     * Lifetime of keys minted from the quiz page.
     *
     * @return int Seconds.
     */
    public static function launch_lifetime(): int {
        return self::lifetime('launchkeylifetime', self::DEFAULT_LAUNCH_LIFETIME);
    }

    /**
     * Lifetime of keys minted for an exam portal.
     *
     * @return int Seconds.
     */
    public static function portal_lifetime(): int {
        return self::lifetime('portalkeylifetime', self::DEFAULT_PORTAL_LIFETIME);
    }

    /**
     * Read a lifetime setting and keep it in the allowed range.
     *
     * @param string $name Setting name.
     * @param int $default Default in seconds.
     * @return int Seconds.
     */
    private static function lifetime(string $name, int $default): int {
        $value = self::get($name);
        $value = ($value === false || $value === '') ? $default : (int)$value;
        return max(self::MIN_LIFETIME, min(self::MAX_LIFETIME, $value));
    }

    /**
     * Whether keys minted from the quiz page are bound to the browser's IP address.
     *
     * @return bool
     */
    public static function bind_launch_ip(): bool {
        $value = self::get('bindlaunchip');
        return $value === false || !empty($value);
    }

    /**
     * Whether portal keys are bound to the student IP address the portal reports.
     *
     * @return bool
     */
    public static function bind_portal_ip(): bool {
        $value = self::get('bindportalip');
        return $value === false || !empty($value);
    }

    /**
     * Seconds during which a key that was just used can be presented again.
     *
     * Safe Exam Browser for Windows requests a launch link with a HEAD and a GET request before its browser
     * opens it, each time without cookies. The key has to survive until the browser has started, which takes
     * a while on slow computers. 0 makes keys strictly single-use and stops launch links working on Windows.
     *
     * @return int Seconds.
     */
    public static function redeem_grace(): int {
        $value = self::get('redeemgrace');
        $value = ($value === false || $value === '') ? self::DEFAULT_REDEEM_GRACE : (int)$value;
        return max(0, min(self::MAX_LIFETIME, $value));
    }

    /**
     * Delay of the hand-over page between sign-in and the SEB configuration download.
     *
     * @return int Seconds.
     */
    public static function redirect_delay(): int {
        $value = self::get('redirectdelay');
        $value = ($value === false || $value === '') ? self::DEFAULT_REDIRECT_DELAY : (int)$value;
        return max(0, min(30, $value));
    }

    /**
     * User field that the portal's identifier is matched against.
     *
     * @return string One of username, email or idnumber.
     */
    public static function portal_user_field(): string {
        $value = (string)self::get('portaluserfield');
        return in_array($value, ['username', 'email', 'idnumber'], true) ? $value : 'username';
    }

    /**
     * Whether the user information endpoint for SEB clients answers.
     *
     * @return bool
     */
    public static function userinfo_enabled(): bool {
        $value = self::get('userinfoenabled');
        return $value === false || !empty($value);
    }

    /**
     * Whether launching from the quiz page (mode 1) is allowed on this site.
     *
     * @return bool
     */
    public static function launch_enabled(): bool {
        $value = self::get('launchenabled');
        return self::enabled() && ($value === false || !empty($value));
    }

    /**
     * Role ids that may be signed in automatically; empty means any role.
     *
     * @return int[]
     */
    public static function allowed_roles(): array {
        return self::role_ids('allowedroles');
    }

    /**
     * Role ids that are never signed in automatically.
     *
     * @return int[]
     */
    public static function denied_roles(): array {
        return self::role_ids('deniedroles');
    }

    /**
     * Read a role list setting.
     *
     * @param string $name Setting name.
     * @return int[]
     */
    private static function role_ids(string $name): array {
        $value = (string)self::get($name);
        if ($value === '') {
            return [];
        }
        return array_values(array_filter(array_map('intval', explode(',', $value))));
    }

    /**
     * What the web service hands to the exam portal.
     *
     * @return string One of the DELIVERY_* constants.
     */
    public static function portal_delivery(): string {
        $value = (string)self::get('portaldelivery');
        return in_array($value, [self::DELIVERY_BOTH, self::DELIVERY_LINK, self::DELIVERY_CONFIG], true)
            ? $value : self::DELIVERY_BOTH;
    }

    /**
     * Default of the mode 1 switch on new quizzes.
     *
     * @return bool
     */
    public static function default_launch(): bool {
        return !empty(self::get('defaultlaunch'));
    }

    /**
     * Default of the mode 2 switch on new quizzes.
     *
     * @return bool
     */
    public static function default_portal(): bool {
        return !empty(self::get('defaultportal'));
    }

    /**
     * Seconds the launch button stays in the "starting" state after a click.
     *
     * @return int Seconds.
     */
    public static function relaunch_cooldown(): int {
        $value = self::get('relaunchcooldown');
        $value = ($value === false || $value === '') ? self::DEFAULT_RELAUNCH_COOLDOWN : (int)$value;
        return max(1, min(60, $value));
    }
}

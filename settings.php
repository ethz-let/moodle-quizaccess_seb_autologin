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
 * Site settings of quizaccess_seb_autologin.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_seb_autologin\local\settings as config;

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $component = 'quizaccess_seb_autologin';

    $settings->add(new admin_setting_heading(
        "{$component}/generalheading",
        get_string('settings:general', $component),
        get_string('settings:general_desc', $component)
    ));

    $settings->add(new admin_setting_configcheckbox(
        "{$component}/enabled",
        get_string('settings:enabled', $component),
        get_string('settings:enabled_desc', $component),
        1
    ));

    $setting = new admin_setting_configduration(
        "{$component}/redeemgrace",
        get_string('settings:redeemgrace', $component),
        get_string('settings:redeemgrace_desc', $component),
        config::DEFAULT_REDEEM_GRACE,
        1
    );
    $setting->set_max_duration(config::MAX_LIFETIME);
    $settings->add($setting);

    // Defaults: everyone who can attempt the quiz, except teachers and managers, who sign in themselves.
    $settings->add(new admin_setting_pickroles(
        "{$component}/allowedroles",
        get_string('settings:allowedroles', $component),
        get_string('settings:allowedroles_desc', $component),
        []
    ));

    $settings->add(new admin_setting_pickroles(
        "{$component}/deniedroles",
        get_string('settings:deniedroles', $component),
        get_string('settings:deniedroles_desc', $component),
        ['manager', 'coursecreator', 'editingteacher', 'teacher']
    ));

    $settings->add(new admin_setting_configcheckbox(
        "{$component}/userinfoenabled",
        get_string('settings:userinfoenabled', $component),
        get_string('settings:userinfoenabled_desc', $component),
        1
    ));

    // Mode 1: launch from the quiz page.
    $settings->add(new admin_setting_heading(
        "{$component}/launchheading",
        get_string('settings:launch', $component),
        get_string('settings:launch_desc', $component)
    ));

    $settings->add(new admin_setting_configcheckbox(
        "{$component}/launchenabled",
        get_string('settings:launchenabled', $component),
        get_string('settings:launchenabled_desc', $component),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        "{$component}/defaultlaunch",
        get_string('settings:defaultlaunch', $component),
        get_string('settings:defaultlaunch_desc', $component),
        0
    ));
    $settings->hide_if("{$component}/defaultlaunch", "{$component}/launchenabled");

    $setting = new admin_setting_configduration(
        "{$component}/launchkeylifetime",
        get_string('settings:launchkeylifetime', $component),
        get_string('settings:launchkeylifetime_desc', $component),
        config::DEFAULT_LAUNCH_LIFETIME,
        1
    );
    $setting->set_min_duration(config::MIN_LIFETIME);
    $setting->set_max_duration(config::MAX_LIFETIME);
    $settings->add($setting);
    $settings->hide_if("{$component}/launchkeylifetime", "{$component}/launchenabled");

    $settings->add(new admin_setting_configcheckbox(
        "{$component}/bindlaunchip",
        get_string('settings:bindlaunchip', $component),
        get_string('settings:bindlaunchip_desc', $component),
        1
    ));
    $settings->hide_if("{$component}/bindlaunchip", "{$component}/launchenabled");

    $setting = new admin_setting_configduration(
        "{$component}/relaunchcooldown",
        get_string('settings:relaunchcooldown', $component),
        get_string('settings:relaunchcooldown_desc', $component),
        config::DEFAULT_RELAUNCH_COOLDOWN,
        1
    );
    $setting->set_min_duration(1);
    $setting->set_max_duration(60);
    $settings->add($setting);
    $settings->hide_if("{$component}/relaunchcooldown", "{$component}/launchenabled");

    $setting = new admin_setting_configduration(
        "{$component}/redirectdelay",
        get_string('settings:redirectdelay', $component),
        get_string('settings:redirectdelay_desc', $component),
        config::DEFAULT_REDIRECT_DELAY,
        1
    );
    $setting->set_max_duration(30);
    $settings->add($setting);
    $settings->hide_if("{$component}/redirectdelay", "{$component}/launchenabled");

    // Mode 2: launch from an exam portal.
    $setupurl = new \core\url('/mod/quiz/accessrule/seb_autologin/portalsetup.php');
    $settings->add(new admin_setting_heading(
        "{$component}/portalheading",
        get_string('settings:portal', $component),
        get_string('settings:portal_desc', $component, $setupurl->out())
    ));

    $settings->add(new admin_setting_configcheckbox(
        "{$component}/portalenabled",
        get_string('settings:portalenabled', $component),
        get_string('settings:portalenabled_desc', $component),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        "{$component}/defaultportal",
        get_string('settings:defaultportal', $component),
        get_string('settings:defaultportal_desc', $component),
        0
    ));
    $settings->hide_if("{$component}/defaultportal", "{$component}/portalenabled");

    $settings->add(new admin_setting_configselect(
        "{$component}/portaldelivery",
        get_string('settings:portaldelivery', $component),
        get_string('settings:portaldelivery_desc', $component),
        config::DELIVERY_BOTH,
        [
            config::DELIVERY_BOTH => get_string('settings:portaldelivery_both', $component),
            config::DELIVERY_LINK => get_string('settings:portaldelivery_link', $component),
            config::DELIVERY_CONFIG => get_string('settings:portaldelivery_config', $component),
        ]
    ));
    $settings->hide_if("{$component}/portaldelivery", "{$component}/portalenabled");

    $setting = new admin_setting_configduration(
        "{$component}/portalkeylifetime",
        get_string('settings:portalkeylifetime', $component),
        get_string('settings:portalkeylifetime_desc', $component),
        config::DEFAULT_PORTAL_LIFETIME,
        1
    );
    $setting->set_min_duration(config::MIN_LIFETIME);
    $setting->set_max_duration(config::MAX_LIFETIME);
    $settings->add($setting);
    $settings->hide_if("{$component}/portalkeylifetime", "{$component}/portalenabled");

    $settings->add(new admin_setting_configselect(
        "{$component}/portaluserfield",
        get_string('settings:portaluserfield', $component),
        get_string('settings:portaluserfield_desc', $component),
        'username',
        [
            'username' => get_string('username'),
            'email' => get_string('email'),
            'idnumber' => get_string('idnumber'),
        ]
    ));
    $settings->hide_if("{$component}/portaluserfield", "{$component}/portalenabled");

    $settings->add(new admin_setting_configcheckbox(
        "{$component}/bindportalip",
        get_string('settings:bindportalip', $component),
        get_string('settings:bindportalip_desc', $component),
        1
    ));
    $settings->hide_if("{$component}/bindportalip", "{$component}/portalenabled");

    $hidden = !empty($module) && $module->is_enabled() === false;
    $ADMIN->add('modsettingsquizcat', new admin_externalpage(
        'quizaccess_seb_autologin_portalsetup',
        get_string('portalsetup', $component),
        $setupurl,
        'moodle/site:config',
        $hidden
    ));
}

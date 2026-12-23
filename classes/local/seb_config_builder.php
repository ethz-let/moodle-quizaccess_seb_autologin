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
 * Builds a per-student SEB configuration file for portal launches.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

use CFPropertyList\CFBoolean;
use CFPropertyList\CFString;
use quizaccess_seb\property_list;
use quizaccess_seb\seb_quiz_settings;
use quizaccess_seb\settings_provider;

/**
 * Builds a per-student SEB configuration file for portal launches.
 *
 * The quiz configuration is taken as Moodle serves it, and only its startURL is replaced by the tokenised
 * auto-login URL. Because SEB hashes the whole file, the Config Key of the result differs from the one Moodle
 * expects: this file only passes the SEB checks of quizzes set to "Use an existing SEB client configuration".
 * For the other modes the launch link is the right delivery, see the README.
 */
final class seb_config_builder {
    /**
     * Build the configuration.
     *
     * @param int $quizid Quiz id.
     * @param int $sebmode SEB usage of the quiz.
     * @param string $starturl The tokenised auto-login start URL.
     * @return string|null Plist XML, or null when the quiz configuration cannot be read (encrypted upload).
     */
    public static function build(int $quizid, int $sebmode, string $starturl): ?string {
        if ($sebmode === settings_provider::USE_SEB_CLIENT_CONFIG) {
            // Moodle stores no configuration in this mode: produce a minimal file that only opens the quiz.
            // SEB applies its built-in defaults for everything else, not the local client settings of the computer.
            $plist = new property_list();
            $plist->add_element_to_root('startURL', new CFString($starturl));
            $plist->add_element_to_root('sendBrowserExamKey', new CFBoolean(true));
            return $plist->to_xml();
        }

        $xml = seb_quiz_settings::get_config_by_quiz_id($quizid);
        if (empty($xml)) {
            return null;
        }

        try {
            $plist = new property_list($xml);
        } catch (\Throwable $e) {
            // Uploaded files may be encrypted or compressed, which Moodle cannot rewrite.
            return null;
        }
        $plist->set_or_update_value('startURL', new CFString($starturl));
        return $plist->to_xml();
    }
}

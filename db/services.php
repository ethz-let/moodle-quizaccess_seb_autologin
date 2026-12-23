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
 * Web service definitions of quizaccess_seb_autologin.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'quizaccess_seb_autologin_get_seb_config' => [
        'classname' => \quizaccess_seb_autologin\external\get_seb_config::class,
        'description' => 'Mint a short-lived SEB auto-login key for a student and return the launch link and SEB configuration.',
        'type' => 'write',
        'ajax' => false,
        'loginrequired' => true,
        'capabilities' => 'quizaccess/seb_autologin:generateconfig',
    ],
];

$services = [
    'SEB Autologin Portal Service' => [
        'functions' => ['quizaccess_seb_autologin_get_seb_config'],
        'requiredcapability' => 'quizaccess/seb_autologin:generateconfig',
        'restrictedusers' => 1,
        'enabled' => 0,
        'shortname' => 'quizaccess_seb_autologin_portal',
        'downloadfiles' => 0,
        'uploadfiles' => 0,
    ],
];

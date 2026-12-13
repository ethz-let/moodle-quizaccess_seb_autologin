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
 * User information for SEB clients, sent as response headers.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// SEB clients call this without a Moodle login form; a guest or anonymous request only gets 0.
// phpcs:disable moodle.Files.RequireLogin.Missing

use quizaccess_seb_autologin\local\settings;

define('NO_DEBUG_DISPLAY', true);

require(__DIR__ . '/../../../../config.php');

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!settings::enabled() || !settings::userinfo_enabled() || !isloggedin() || isguestuser()) {
    echo 0;
    die();
}

header('X-LMS-USER-ID: ' . (int)$USER->id);
header('X-LMS-USER-USERNAME: ' . clean_param($USER->username, PARAM_USERNAME));
header('X-LMS-USER-EMAIL: ' . clean_param($USER->email, PARAM_EMAIL));
header('X-LMS-USER-IDNUMBER: ' . clean_param($USER->idnumber, PARAM_NOTAGS));
echo (int)$USER->id;

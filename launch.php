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
 * Mode 1: mint a launch key when the student clicks the SEB launch button, then hand it to SEB.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_seb_autologin\local\key_manager;
use quizaccess_seb_autologin\local\launch_urls;
use quizaccess_seb_autologin\local\quiz_state;
use quizaccess_seb_autologin\local\settings;
use quizaccess_seb_autologin\local\user_guard;

require(__DIR__ . '/../../../../config.php');

$cmid = required_param('cmid', PARAM_INT);

$cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
require_login($cm->course, false, $cm);

$context = \core\context\module::instance($cm->id);
$PAGE->set_url(new \core\url('/mod/quiz/accessrule/seb_autologin/launch.php', ['cmid' => $cm->id]));

if (!confirm_sesskey()) {
    // The quiz page is older than the current session, for example after signing in again: send the student
    // back to a fresh quiz page instead of showing an error, so the next click works.
    redirect(
        new \core\url('/mod/quiz/view.php', ['id' => $cm->id]),
        get_string('launchrefreshed', 'quizaccess_seb_autologin'),
        null,
        \core\output\notification::NOTIFY_INFO
    );
}
require_capability('mod/quiz:attempt', $context);

// The standard launch link of the SEB access rule, used whenever auto-login does not apply.
$fallback = \quizaccess_seb\link_generator::get_link((string)$cm->id, true, launch_urls::is_secure());

$state = quiz_state::load((int)$cm->instance);
if (!$state->launch_available() || !launch_urls::is_secure()) {
    launch_urls::redirect_to_seb($fallback);
}

try {
    user_guard::require_eligible(\core\user::get_user($USER->id, '*', MUST_EXIST), $cm);
} catch (\core\exception\moodle_exception $e) {
    // Privileged users and users without access start SEB the normal way and sign in there.
    launch_urls::redirect_to_seb($fallback);
}

$iprestriction = settings::bind_launch_ip() ? getremoteaddr(null) : null;
$minted = key_manager::mint((int)$USER->id, (int)$cm->id, settings::launch_lifetime(), $iprestriction);

\quizaccess_seb_autologin\event\launch_key_created::create([
    'context' => $context,
    'other' => ['ipbound' => !empty($iprestriction), 'validuntil' => $minted->validuntil],
])->trigger();

launch_urls::redirect_to_seb(launch_urls::seb_link((int)$cm->id, (int)$USER->id, $minted->key));

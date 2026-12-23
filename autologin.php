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
 * Shared auto-login endpoint: redeems a launch key inside SEB and signs the student in.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The key replaces the login, so this page cannot require one.
// phpcs:disable moodle.Files.RequireLogin.Missing

use quizaccess_seb_autologin\event\autologin_completed;
use quizaccess_seb_autologin\local\key_manager;
use quizaccess_seb_autologin\local\launch_urls;
use quizaccess_seb_autologin\local\refusal;
use quizaccess_seb_autologin\local\settings;
use quizaccess_seb_autologin\local\user_guard;

require(__DIR__ . '/../../../../config.php');

$cmid = required_param('id', PARAM_INT);
$userid = required_param('userid', PARAM_INT);
$key = required_param('key', PARAM_ALPHANUM);
$next = optional_param('next', launch_urls::NEXT_CONFIG, PARAM_ALPHA);

// Keep the key out of the page URL, so it is never written to logs or links.
$PAGE->set_url(new \core\url('/mod/quiz/accessrule/seb_autologin/autologin.php'));
$PAGE->set_context(\core\context\system::instance());

$cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') {
    // Safe Exam Browser for Windows first checks whether the link exists. Nothing is redeemed by that request:
    // it only has to succeed, and the type has to be HTML so SEB opens the link in its browser.
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    die();
}

$context = \core\context\module::instance($cm->id);

$target = $next === launch_urls::NEXT_QUIZ
    ? new \core\url('/mod/quiz/view.php', ['id' => $cm->id])
    : new \core\url('/mod/quiz/accessrule/seb_autologin/middleman.php', ['cmid' => $cm->id]);

$relateduserid = null;
try {
    // The browser of SEB may request the URL again, for example on reload, and then already carries the session.
    if (isloggedin() && !isguestuser()) {
        if ((int)$USER->id === $userid) {
            redirect($target);
        }
        throw new \core\exception\moodle_exception('error:otheruserloggedin', 'quizaccess_seb_autologin');
    }
    if (!settings::enabled()) {
        throw new \core\exception\moodle_exception('error:disabled', 'quizaccess_seb_autologin');
    }
    if (!is_https()) {
        throw new \core\exception\moodle_exception('error:httpsrequired', 'quizaccess_seb_autologin');
    }

    $record = key_manager::redeem($key, (int)$cm->id, $userid);
    $relateduserid = $record->userid;

    $user = get_complete_user_data('id', $record->userid);
    if (!$user) {
        throw new \core\exception\moodle_exception('error:usernotfound', 'quizaccess_seb_autologin');
    }
    // Checked again on redemption: roles, enrolments or suspension may have changed since the key was minted.
    user_guard::require_eligible($user, $cm);
} catch (\core\exception\moodle_exception $e) {
    // A used or expired key is common after SEB was closed or restarted: explain how to continue
    // instead of showing a bare error.
    refusal::log($e, $context, $relateduserid);
    refusal::show_page($e, $cm);
}

complete_user_login($user);
\core\session\manager::apply_concurrent_login_limit($user->id, session_id());

autologin_completed::create([
    'context' => $context,
    'userid' => $user->id,
    'other' => ['next' => $next === launch_urls::NEXT_QUIZ ? launch_urls::NEXT_QUIZ : launch_urls::NEXT_CONFIG],
])->trigger();

redirect($target);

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
 * Logs refused auto-login requests.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

use quizaccess_seb_autologin\event\autologin_failed;

/**
 * Logs refused auto-login requests before the error reaches the user.
 */
final class refusal {
    /**
     * Short reason code for the log, from a plugin error string.
     *
     * @param \core\exception\moodle_exception $e The exception.
     * @return string
     */
    public static function reason(\core\exception\moodle_exception $e): string {
        return str_starts_with($e->errorcode, 'error:') ? substr($e->errorcode, 6) : $e->errorcode;
    }

    /**
     * Log a refused request.
     *
     * @param \core\exception\moodle_exception $e The reason.
     * @param \core\context $context Context of the quiz, or the system context.
     * @param int|null $relateduserid The user the request was for, once known.
     * @param string $source autologin, launch or portal.
     */
    public static function log(
        \core\exception\moodle_exception $e,
        \core\context $context,
        ?int $relateduserid,
        string $source = 'autologin'
    ): void {
        autologin_failed::create([
            'context' => $context,
            'relateduserid' => $relateduserid,
            'other' => ['reason' => self::reason($e), 'source' => $source],
        ])->trigger();
    }

    /**
     * Log the refusal and rethrow the exception.
     *
     * @param \core\exception\moodle_exception $e The reason.
     * @param \core\context $context Context of the quiz, or the system context.
     * @param int|null $relateduserid The user the request was for, once known.
     * @param string $source autologin, launch or portal.
     * @return never
     * @throws \core\exception\moodle_exception Always.
     */
    public static function fail(
        \core\exception\moodle_exception $e,
        \core\context $context,
        ?int $relateduserid,
        string $source = 'autologin'
    ): never {
        self::log($e, $context, $relateduserid, $source);
        throw $e;
    }

    /**
     * Show the page SEB displays when a key cannot be used, then stop.
     *
     * It names the reason, tells the student that every new start from the quiz page or the exam portal
     * creates a new link, and offers the normal sign-in, which returns to the quiz.
     *
     * @param \core\exception\moodle_exception $e The reason.
     * @param \stdClass $cm Quiz course module.
     * @return never
     */
    public static function show_page(\core\exception\moodle_exception $e, \stdClass $cm): never {
        global $OUTPUT, $PAGE, $SESSION;

        $quizurl = new \core\url('/mod/quiz/view.php', ['id' => $cm->id]);
        $SESSION->wantsurl = $quizurl->out(false);

        $PAGE->set_pagelayout('login');
        $PAGE->set_title(get_string('autologinfailed', 'quizaccess_seb_autologin'));
        $PAGE->set_heading(get_string('autologinfailed', 'quizaccess_seb_autologin'));

        echo $OUTPUT->header();
        echo $OUTPUT->notification($e->getMessage(), \core\output\notification::NOTIFY_WARNING, false);
        echo \core\output\html_writer::tag('p', get_string('autologinfailed_help', 'quizaccess_seb_autologin'));
        echo $OUTPUT->single_button(
            new \core\url('/login/index.php'),
            get_string('signinmanually', 'quizaccess_seb_autologin'),
            'get',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        );
        echo $OUTPUT->footer();
        die();
    }
}

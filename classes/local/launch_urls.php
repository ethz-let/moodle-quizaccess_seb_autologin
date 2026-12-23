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
 * Builds the URLs used to hand a key to Safe Exam Browser.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

/**
 * Builds the URLs used to hand a key to Safe Exam Browser.
 */
final class launch_urls {
    /** After sign-in, download the quiz configuration (link flow). */
    public const NEXT_CONFIG = 'config';

    /** After sign-in, open the quiz (configuration file flow, the URL is the start URL). */
    public const NEXT_QUIZ = 'quiz';

    /**
     * The auto-login endpoint for a key.
     *
     * @param int $cmid Quiz course module.
     * @param int $userid The student.
     * @param string $key The key value.
     * @param string $next One of the NEXT_* constants.
     * @return \core\url
     */
    public static function autologin(int $cmid, int $userid, string $key, string $next): \core\url {
        return new \core\url('/mod/quiz/accessrule/seb_autologin/autologin.php', [
            'id' => $cmid,
            'userid' => $userid,
            'key' => $key,
            'next' => $next,
        ]);
    }

    /**
     * A seb:// or sebs:// link that makes SEB sign in and then load the quiz configuration from Moodle.
     *
     * @param int $cmid Quiz course module.
     * @param int $userid The student.
     * @param string $key The key value.
     * @return string
     */
    public static function seb_link(int $cmid, int $userid, string $key): string {
        $url = self::autologin($cmid, $userid, $key, self::NEXT_CONFIG);
        $url->set_scheme(self::is_secure() ? 'sebs' : 'seb');
        return $url->out(false);
    }

    /**
     * The https:// start URL placed in a generated SEB configuration file.
     *
     * @param int $cmid Quiz course module.
     * @param int $userid The student.
     * @param string $key The key value.
     * @return string
     */
    public static function start_url(int $cmid, int $userid, string $key): string {
        return self::autologin($cmid, $userid, $key, self::NEXT_QUIZ)->out(false);
    }

    /**
     * Whether the site runs on https, judged from wwwroot so it also works in web service and CLI requests.
     *
     * @return bool
     */
    public static function is_secure(): bool {
        return is_https();
    }

    /**
     * Send the browser to a seb:// or sebs:// link and stop.
     *
     * Core redirect() cleans URLs as HTML and drops unknown schemes, so the Location header is sent here,
     * as tool_mobile does for its app scheme. The body keeps a link for browsers that do not follow it.
     *
     * @param string $url The seb:// or sebs:// link.
     * @return never
     */
    public static function redirect_to_seb(string $url): never {
        if (!preg_match('~^sebs?://~', $url)) {
            throw new \core\exception\coding_exception('Only seb:// and sebs:// links can be sent here.');
        }
        \core\session\manager::write_close();
        http_response_code(303);
        header('Location: ' . $url);
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Content-Type: text/html; charset=utf-8');
        echo \core\output\html_writer::link($url, get_string('launchseb', 'quizaccess_seb_autologin'));
        die();
    }
}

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
 * Point the "Launch Safe Exam Browser" button of a quiz to the auto-login launcher.
 *
 * Without JavaScript the button keeps its standard target and SEB asks the student to sign in.
 *
 * @module     quizaccess_seb_autologin/launch
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Path of the configuration download of the core SEB access rule. */
const CONFIG_PATH = '/mod/quiz/accessrule/seb/config.php';

/**
 * Whether a link is the SEB launch link of the given quiz.
 *
 * @param {HTMLAnchorElement} link The link.
 * @param {number} cmid Course module id of the quiz.
 * @returns {boolean}
 */
const isLaunchLink = (link, cmid) => {
    let url;
    try {
        url = new URL(link.getAttribute('href'));
    } catch (e) {
        return false;
    }
    return url.pathname.endsWith(CONFIG_PATH) && url.searchParams.get('cmid') === String(cmid);
};

/**
 * Rewrite the launch links of the quiz.
 *
 * @param {number} cmid Course module id of the quiz.
 * @param {string} launchUrl URL of the auto-login launcher.
 */
export const init = (cmid, launchUrl) => {
    document.querySelectorAll('a[href^="seb://"], a[href^="sebs://"]').forEach((link) => {
        if (isLaunchLink(link, cmid)) {
            link.setAttribute('href', launchUrl);
            link.dataset.quizaccessSebAutologin = 'launch';
        }
    });
};

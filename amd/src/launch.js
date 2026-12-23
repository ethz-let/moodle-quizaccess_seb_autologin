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
 * Point the "Launch Safe Exam Browser" button of a quiz to the auto-login launcher and keep it usable.
 *
 * Every click goes to launch.php, which creates a new single-use key, so starting SEB again after it was
 * closed, crashed or blocked never needs a page reload. After a click the button shows a short "starting"
 * state, which also stops double clicks, and then offers to launch again.
 *
 * Without JavaScript the button keeps its standard target and SEB asks the student to sign in.
 *
 * @module     quizaccess_seb_autologin/launch
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';

/** Path of the configuration download of the core SEB access rule. */
const CONFIG_PATH = '/mod/quiz/accessrule/seb/config.php';

/** Data attribute holding the state of a rewritten button. */
const STATE = 'quizaccessSebAutologinState';

/** Labels, loaded once. */
let labels = null;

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
 * The status line below a button, created on first use.
 *
 * @param {HTMLAnchorElement} link The button.
 * @returns {HTMLElement}
 */
const getStatus = (link) => {
    const id = `${link.id || 'quizaccess_seb_autologin-launch'}-status`;
    let status = document.getElementById(id);
    if (!status) {
        status = document.createElement('p');
        status.id = id;
        status.className = 'quizaccess_seb_autologin-status small mt-2';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        (link.closest('.singlebutton') || link).after(status);
        link.setAttribute('aria-describedby', id);
    }
    return status;
};

/**
 * Show the "starting" state: the button cannot be clicked again for a moment.
 *
 * @param {HTMLAnchorElement} link The button.
 */
const setStarting = (link) => {
    link.dataset[STATE] = 'starting';
    link.classList.add('disabled');
    link.setAttribute('aria-disabled', 'true');
    if (labels) {
        link.textContent = labels.starting;
        getStatus(link).textContent = labels.startinghelp;
    }
};

/**
 * Show the ready state. After a launch the button offers to start SEB again.
 *
 * @param {HTMLAnchorElement} link The button.
 * @param {boolean} launched Whether SEB was started from this page already.
 */
const setReady = (link, launched) => {
    link.dataset[STATE] = launched ? 'launched' : 'ready';
    link.classList.remove('disabled');
    link.removeAttribute('aria-disabled');
    if (labels && launched) {
        link.textContent = labels.again;
        getStatus(link).textContent = labels.againhelp;
    }
};

/**
 * Rewrite the launch links of the quiz.
 *
 * @param {number} cmid Course module id of the quiz.
 * @param {string} launchUrl URL of the auto-login launcher.
 * @param {number} cooldown Seconds the button stays in the "starting" state after a click.
 */
export const init = (cmid, launchUrl, cooldown = 10) => {
    const links = [...document.querySelectorAll('a[href^="seb://"], a[href^="sebs://"]')]
        .filter((link) => isLaunchLink(link, cmid));
    if (!links.length) {
        return;
    }

    getStrings([
        {key: 'launchstarting', component: 'quizaccess_seb_autologin'},
        {key: 'launchstartinghelp', component: 'quizaccess_seb_autologin'},
        {key: 'launchagain', component: 'quizaccess_seb_autologin'},
        {key: 'launchagainhelp', component: 'quizaccess_seb_autologin'},
    ]).then(([starting, startinghelp, again, againhelp]) => {
        labels = {starting, startinghelp, again, againhelp};
        return labels;
    }).catch(() => null);

    links.forEach((link) => {
        link.setAttribute('href', launchUrl);
        setReady(link, false);
        link.addEventListener('click', (e) => {
            if (link.dataset[STATE] === 'starting') {
                // A second click would only create another key while SEB is already starting.
                e.preventDefault();
                return;
            }
            // Let the browser follow the link: launch.php creates a new key and hands it to SEB.
            setStarting(link);
            window.setTimeout(() => setReady(link, true), Math.max(1, cooldown) * 1000);
        });
    });

    // Coming back with the browser history restores the page as it was: make the buttons usable again.
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            links.filter((link) => link.dataset[STATE] === 'starting').forEach((link) => setReady(link, true));
        }
    });
};

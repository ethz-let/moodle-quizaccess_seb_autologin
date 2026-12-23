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
 * Hand-over page between the SEB sign-in and the download of the quiz configuration.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_seb_autologin\local\launch_urls;
use quizaccess_seb_autologin\local\settings;

require(__DIR__ . '/../../../../config.php');

$cmid = required_param('cmid', PARAM_INT);

$cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
require_login($cm->course, false, $cm);

$PAGE->set_url(new \core\url('/mod/quiz/accessrule/seb_autologin/middleman.php', ['cmid' => $cm->id]));
$PAGE->set_pagelayout('redirect');
$PAGE->set_title(get_string('pageshouldredirect'));

// SEB keeps the new session cookie only when it receives a page, not a plain HTTP redirect, before it
// loads the configuration. This page gives it that page and then continues to the quiz configuration.
$configurl = \quizaccess_seb\link_generator::get_link((string)$cm->id, false, launch_urls::is_secure());

echo $OUTPUT->redirect_message(
    new \core\url($configurl),
    get_string('handover', 'quizaccess_seb_autologin'),
    settings::redirect_delay(),
    false
);

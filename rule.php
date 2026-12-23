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
 * Quiz access rule that signs students in automatically inside Safe Exam Browser.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;
use quizaccess_seb_autologin\local\quiz_state;
use quizaccess_seb_autologin\local\settings;
use quizaccess_seb_autologin\local\user_guard;

/**
 * Quiz access rule that signs students in automatically inside Safe Exam Browser.
 *
 * The rule never restricts access. It points the SEB launch button of the quiz page to the auto-login
 * launcher (mode 1) and stores whether exam portals may request launches for the quiz (mode 2).
 */
class quizaccess_seb_autologin extends access_rule_base {
    /**
     * Return an instance of the rule if it applies to the quiz.
     *
     * @param quiz_settings $quizobj Information about the quiz.
     * @param int $timenow The time that should be considered as 'now'.
     * @param bool $canignoretimelimits Whether the user is exempt from time limits.
     * @return access_rule_base|null
     */
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        if (!settings::enabled() || empty($quizobj->get_quiz()->sebautologinenabled)) {
            return null;
        }
        return new self($quizobj, $timenow);
    }

    /**
     * Add the rule settings to the quiz form.
     *
     * @param mod_quiz_mod_form $quizform The quiz settings form.
     * @param MoodleQuickForm $mform The wrapped form.
     */
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        if (!settings::enabled()) {
            return;
        }
        $component = 'quizaccess_seb_autologin';

        $mform->addElement('header', 'seb_autologinheader', get_string('pluginname', $component));

        $mform->addElement('selectyesno', 'sebautologinenabled', get_string('enableseb_autologin', $component));
        $mform->setType('sebautologinenabled', PARAM_INT);
        $mform->setDefault('sebautologinenabled', settings::default_launch() ? 1 : 0);
        $mform->addHelpButton('sebautologinenabled', 'enableseb_autologin', $component);
        // The launch button only exists when Moodle serves the configuration (manual, template, upload).
        $mform->disabledIf('sebautologinenabled', 'seb_requiresafeexambrowser', 'in', [0, 4]);
        if (!settings::launch_enabled()) {
            $mform->hardFreeze('sebautologinenabled');
            $mform->addElement(
                'static',
                'sebautologinenabledinfo',
                '',
                \core\output\html_writer::span(get_string('launchdisabledsite', $component), 'small')
            );
        }

        $mform->addElement('selectyesno', 'sebautologinportal', get_string('enableportal', $component));
        $mform->setType('sebautologinportal', PARAM_INT);
        $mform->setDefault('sebautologinportal', settings::default_portal() ? 1 : 0);
        $mform->addHelpButton('sebautologinportal', 'enableportal', $component);
        $mform->disabledIf('sebautologinportal', 'seb_requiresafeexambrowser', 'eq', 0);
        if (!settings::portal_enabled()) {
            $mform->hardFreeze('sebautologinportal');
            $mform->addElement(
                'static',
                'sebautologinportalinfo',
                '',
                \core\output\html_writer::span(get_string('portaldisabledsite', $component), 'small')
            );
        }
    }

    /**
     * Save the rule settings when the quiz form is submitted.
     *
     * @param stdClass $quiz Data from the quiz form, including $quiz->id.
     */
    public static function save_settings($quiz) {
        global $DB;

        if (!settings::enabled()) {
            // The fields were not on the form: keep what is stored.
            return;
        }

        $record = $DB->get_record('quizaccess_seb_autologin', ['sebautologinquizid' => $quiz->id]);
        // Fields that are frozen, disabled or not part of the request keep the stored value; new quizzes get the
        // site default. This never switches anything on by itself: a launch also needs a matching SEB mode.
        $launch = $record ? !empty($record->sebautologinenabled) : settings::default_launch();
        if (settings::launch_enabled() && isset($quiz->sebautologinenabled)) {
            $launch = !empty($quiz->sebautologinenabled);
        }
        $portal = $record ? !empty($record->sebautologinportal) : settings::default_portal();
        if (settings::portal_enabled() && isset($quiz->sebautologinportal)) {
            $portal = !empty($quiz->sebautologinportal);
        }

        $data = (object)[
            'sebautologinquizid' => $quiz->id,
            'sebautologinenabled' => (int)$launch,
            'sebautologinportal' => (int)$portal,
        ];
        if ($record) {
            $data->id = $record->id;
            $DB->update_record('quizaccess_seb_autologin', $data);
        } else if ($launch || $portal) {
            $DB->insert_record('quizaccess_seb_autologin', $data);
        }
    }

    /**
     * Delete the rule settings when the quiz is deleted.
     *
     * @param stdClass $quiz Data from the database, including $quiz->id.
     */
    public static function delete_settings($quiz) {
        global $DB;
        $DB->delete_records('quizaccess_seb_autologin', ['sebautologinquizid' => $quiz->id]);
    }

    /**
     * SQL to load the rule settings together with the quiz.
     *
     * @param int $quizid Quiz id, also available as quiz.id in the SQL.
     * @return array Fields, joins and parameters.
     */
    public static function get_settings_sql($quizid): array {
        return [
            'sebautologin.sebautologinenabled AS sebautologinenabled, ' .
                'sebautologin.sebautologinportal AS sebautologinportal',
            'LEFT JOIN {quizaccess_seb_autologin} sebautologin ON sebautologin.sebautologinquizid = quiz.id',
            [],
        ];
    }

    /**
     * Tell eligible students that SEB will sign them in, and wire up the launch button.
     *
     * @return string
     */
    public function description() {
        global $PAGE;

        if (!$this->offers_launch()) {
            return '';
        }

        $cmid = (int)$this->quizobj->get_cmid();
        $launchurl = new \core\url(
            '/mod/quiz/accessrule/seb_autologin/launch.php',
            ['cmid' => $cmid, 'sesskey' => sesskey()]
        );
        $PAGE->requires->js_call_amd(
            'quizaccess_seb_autologin/launch',
            'init',
            [$cmid, $launchurl->out(false), settings::relaunch_cooldown()]
        );

        return get_string('studentinfo', 'quizaccess_seb_autologin');
    }

    /**
     * Whether the current user gets the auto-login launch button on this page.
     *
     * @return bool
     */
    private function offers_launch(): bool {
        global $USER;

        // Also called by web services (mod_quiz_get_quiz_access_information) where there is no page to change.
        if ((defined('WS_SERVER') && WS_SERVER) || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)) {
            return false;
        }
        if (CLI_SCRIPT && !PHPUNIT_TEST) {
            return false;
        }

        // Inside SEB the button would only reconfigure the browser that is already signed in.
        if (str_contains((string)\core_useragent::get_user_agent_string(), 'SEB')) {
            return false;
        }

        if (!is_https() || !isloggedin() || isguestuser()) {
            return false;
        }

        $state = quiz_state::load((int)$this->quizobj->get_quizid());
        $context = $this->quizobj->get_context();
        if (!$state->launch_available() || !has_capability('mod/quiz:attempt', $context)) {
            return false;
        }

        try {
            $user = \core\user::get_user((int)$USER->id, '*', MUST_EXIST);
            user_guard::require_active($user);
            if (user_guard::is_privileged((int)$USER->id)) {
                return false;
            }
            user_guard::require_allowed_role((int)$USER->id, $context);
        } catch (\core\exception\moodle_exception $e) {
            return false;
        }
        return true;
    }
}

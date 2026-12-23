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
 * Event: a student was signed in inside SEB with a launch key.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\event;

/**
 * A student was signed in inside Safe Exam Browser with a launch key.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *
 *      - string next: config (launch link) or quiz (configuration file start URL).
 * }
 */
class autologin_completed extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventautologincompleted', 'quizaccess_seb_autologin');
    }

    /**
     * Event description.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' was signed in inside Safe Exam Browser with a launch key for the " .
            "quiz with course module id '{$this->contextinstanceid}'.";
    }

    /**
     * Related URL.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/mod/quiz/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Validate data.
     *
     * @throws \core\exception\coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel != CONTEXT_MODULE) {
            throw new \core\exception\coding_exception('Context level must be CONTEXT_MODULE.');
        }
        if (!isset($this->other['next'])) {
            throw new \core\exception\coding_exception('The \'next\' value must be set in other.');
        }
    }

    /**
     * Restore mapping of the object id.
     *
     * @return array|bool
     */
    public static function get_objectid_mapping() {
        return false;
    }

    /**
     * Restore mapping of the other values.
     *
     * @return array|bool
     */
    public static function get_other_mapping() {
        return false;
    }
}

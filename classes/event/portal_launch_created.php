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
 * Event: an exam portal requested a SEB launch for a student.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\event;

/**
 * An exam portal requested a Safe Exam Browser launch for a student.
 *
 * The user is the portal service account, the related user is the student.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *
 *      - bool ipbound: whether the key is bound to the student IP address.
 *      - bool hasconfig: whether a configuration file was returned.
 * }
 */
class portal_launch_created extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventportallaunchcreated', 'quizaccess_seb_autologin');
    }

    /**
     * Event description.
     *
     * @return string
     */
    public function get_description() {
        return "The exam portal account with id '{$this->userid}' requested a Safe Exam Browser launch for the user " .
            "with id '{$this->relateduserid}' and the quiz with course module id '{$this->contextinstanceid}'.";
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
        if (empty($this->relateduserid)) {
            throw new \core\exception\coding_exception('The \'relateduserid\' must be set.');
        }
        if (!isset($this->other['ipbound']) || !isset($this->other['hasconfig'])) {
            throw new \core\exception\coding_exception('The \'ipbound\' and \'hasconfig\' values must be set in other.');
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

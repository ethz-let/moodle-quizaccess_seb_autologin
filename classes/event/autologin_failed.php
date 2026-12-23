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
 * Event: an auto-login or launch request was refused.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\event;

/**
 * An auto-login or launch request was refused.
 *
 * Nobody is signed in when this happens, so the event has no acting user. The related user is the user
 * the request was made for, when known.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *
 *      - string reason: short error code, for example expiredkey or privileged.
 *      - string source: autologin, launch or portal.
 * }
 */
class autologin_failed extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventautologinfailed', 'quizaccess_seb_autologin');
    }

    /**
     * Event description.
     *
     * @return string
     */
    public function get_description() {
        $user = $this->relateduserid ? " for the user with id '{$this->relateduserid}'" : '';
        return "A Safe Exam Browser {$this->other['source']} request{$user} was refused with reason " .
            "'{$this->other['reason']}'.";
    }

    /**
     * Related URL.
     *
     * @return \core\url|null
     */
    public function get_url() {
        if ($this->contextlevel == CONTEXT_MODULE) {
            return new \core\url('/mod/quiz/view.php', ['id' => $this->contextinstanceid]);
        }
        return null;
    }

    /**
     * Validate data.
     *
     * @throws \core\exception\coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['reason']) || !isset($this->other['source'])) {
            throw new \core\exception\coding_exception('The \'reason\' and \'source\' values must be set in other.');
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

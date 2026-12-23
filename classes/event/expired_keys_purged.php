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
 * Event: expired launch keys were deleted by the scheduled task.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\event;

/**
 * Expired launch keys were deleted by the scheduled task.
 *
 * @property-read array $other {
 *      Extra information about the event.
 *
 *      - int count: number of keys deleted.
 *      - bool automatic: always true.
 * }
 */
class expired_keys_purged extends \core\event\base {
    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventexpiredkeyspurged', 'quizaccess_seb_autologin');
    }

    /**
     * Event description.
     *
     * @return string
     */
    public function get_description() {
        return "The scheduled task automatically deleted {$this->other['count']} expired SEB launch keys.";
    }

    /**
     * Validate data.
     *
     * @throws \core\exception\coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['count'])) {
            throw new \core\exception\coding_exception('The \'count\' value must be set in other.');
        }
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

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
 * Scheduled task that deletes expired launch keys.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\task;

use quizaccess_seb_autologin\local\key_manager;

/**
 * Deletes expired launch keys, so user_private_key does not grow after large exams.
 */
class purge_expired_keys extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskpurgeexpiredkeys', 'quizaccess_seb_autologin');
    }

    /**
     * Run the task.
     */
    public function execute() {
        $count = key_manager::purge_expired();
        mtrace("Deleted {$count} expired SEB launch keys.");

        if ($count > 0) {
            \quizaccess_seb_autologin\event\expired_keys_purged::create([
                'context' => \core\context\system::instance(),
                'userid' => 0,
                'other' => ['count' => $count, 'automatic' => true],
            ])->trigger();
        }
    }
}

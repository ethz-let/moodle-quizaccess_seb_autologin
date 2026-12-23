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
 * Restore of the per-quiz settings of quizaccess_seb_autologin.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/restore_mod_quiz_access_subplugin.class.php');

/**
 * Restores the per-quiz settings of the rule.
 */
class restore_quizaccess_seb_autologin_subplugin extends restore_mod_quiz_access_subplugin {
    /**
     * Describe the XML paths to process.
     *
     * @return restore_path_element[]
     */
    protected function define_quiz_subplugin_structure() {
        return [
            new restore_path_element($this->get_namefor(''), $this->get_pathfor('/quizaccess_seb_autologin')),
        ];
    }

    /**
     * Process the settings of one quiz.
     *
     * @param array $data Data read from the XML file.
     */
    public function process_quizaccess_seb_autologin($data) {
        global $DB;

        $data = (object)$data;
        $quizid = $this->get_new_parentid('quiz');
        $record = (object)[
            'sebautologinquizid' => $quizid,
            'sebautologinenabled' => empty($data->sebautologinenabled) ? 0 : 1,
            // Backups made with the 1.x releases do not contain the portal setting.
            'sebautologinportal' => empty($data->sebautologinportal) ? 0 : 1,
        ];

        if ($existing = $DB->get_record('quizaccess_seb_autologin', ['sebautologinquizid' => $quizid])) {
            $record->id = $existing->id;
            $DB->update_record('quizaccess_seb_autologin', $record);
        } else {
            $DB->insert_record('quizaccess_seb_autologin', $record);
        }
    }
}

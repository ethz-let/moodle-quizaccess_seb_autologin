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
 * Form of the exam portal setup page.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form of the exam portal setup page: IP restriction and the action to run.
 */
class portal_setup_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $component = 'quizaccess_seb_autologin';
        $hastoken = !empty($this->_customdata['hastoken']);
        $hasuser = !empty($this->_customdata['hasuser']);

        $mform->addElement('text', 'iprestriction', get_string('portaliprestriction', $component), ['size' => 50]);
        $mform->setType('iprestriction', PARAM_TEXT);
        $mform->addHelpButton('iprestriction', 'portaliprestriction', $component);

        $buttons = [];
        $buttons[] = $mform->createElement('submit', 'setup', get_string('portalsetuprun', $component));
        if ($hasuser) {
            $buttons[] = $mform->createElement('submit', 'regenerate', get_string('portaltokenregenerate', $component));
        }
        if ($hastoken) {
            $buttons[] = $mform->createElement('submit', 'revoke', get_string('portaltokenrevoke', $component));
        }
        $mform->addGroup($buttons, 'actions', '', ' ', false);
    }

    /**
     * Validate the IP restriction.
     *
     * @param array $data Submitted data.
     * @param array $files Uploaded files.
     * @return array Errors by field.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $value = trim($data['iprestriction'] ?? '');
        if ($value === '') {
            return $errors;
        }
        foreach (explode(',', $value) as $entry) {
            $entry = trim($entry);
            $address = explode('/', $entry)[0];
            // Moodle subnet syntax also allows partial addresses such as 192.168. and ranges such as 10.0.0.1-20.
            $valid = $entry !== '' && preg_match('~^[0-9a-fA-F:./-]+$~', $entry)
                && (filter_var($address, FILTER_VALIDATE_IP) !== false || preg_match('~^[0-9.]+-?[0-9]*$~', $address));
            if (!$valid) {
                $errors['iprestriction'] = get_string('error:iprestriction', 'quizaccess_seb_autologin', s($entry));
                break;
            }
        }
        return $errors;
    }
}

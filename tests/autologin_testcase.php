<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Shared set-up of the auto-login tests.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin;

/**
 * Shared set-up of the auto-login tests.
 */
abstract class autologin_testcase extends \advanced_testcase {
    /** @var \stdClass Course of the quizzes. */
    protected \stdClass $course;

    /** @var \stdClass Enrolled student. */
    protected \stdClass $student;

    /**
     * Create a course with a student and allow launches from exam portals.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $CFG->wwwroot = 'https://www.example.com/moodle';
        $this->setAdminUser();
        set_config('portalenabled', 1, 'quizaccess_seb_autologin');
        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['username' => 'muller']);
    }

    /**
     * Create a quiz.
     *
     * @param int $sebmode One of the settings_provider::USE_SEB_* constants.
     * @param array $options More quiz settings.
     * @return \stdClass
     */
    protected function create_quiz(int $sebmode, array $options = []): \stdClass {
        return $this->getDataGenerator()->create_module('quiz', $options + [
            'course' => $this->course->id,
            'seb_requiresafeexambrowser' => $sebmode,
            'sebautologinenabled' => 1,
            'sebautologinportal' => 1,
        ]);
    }

    /**
     * Assert that a call is refused.
     *
     * @param string $code Expected error code.
     * @param callable $call The call.
     */
    protected function assert_refused(string $code, callable $call): void {
        try {
            $call();
        } catch (\moodle_exception $e) {
            $this->assertSame($code, $e->errorcode);
            return;
        }
        $this->fail("Expected the error {$code}.");
    }
}

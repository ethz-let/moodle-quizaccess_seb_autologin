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
 * Tests of the access rule, its settings, backup and privacy.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin;

use core_privacy\local\request\approved_contextlist;
use mod_quiz\quiz_settings;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_seb\settings_provider;
use quizaccess_seb_autologin\local\key_manager;
use quizaccess_seb_autologin\privacy\provider;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/autologin_testcase.php');

#[CoversClass(\quizaccess_seb_autologin::class)]
#[CoversClass(\quizaccess_seb_autologin\privacy\provider::class)]
#[CoversClass(\quizaccess_seb_autologin\local\settings::class)]
/**
 * Tests of the access rule, its settings, backup and privacy.
 *
 * @covers \quizaccess_seb_autologin
 * @covers \quizaccess_seb_autologin\privacy\provider
 * @covers \quizaccess_seb_autologin\local\settings
 */
final class rule_test extends autologin_testcase {
    /**
     * The stored settings of a quiz.
     *
     * @param int $quizid Quiz id.
     * @return array Launch and portal switch.
     */
    private function stored(int $quizid): array {
        global $DB;
        $record = $DB->get_record('quizaccess_seb_autologin', ['sebautologinquizid' => $quizid]);
        return $record ? [(int)$record->sebautologinenabled, (int)$record->sebautologinportal] : [];
    }

    /**
     * The site default is off, applies to new quizzes only, and never overrides a choice.
     */
    public function test_site_default(): void {
        $bare = ['course' => $this->course->id, 'seb_requiresafeexambrowser' => settings_provider::USE_SEB_CONFIG_MANUALLY];
        $before = $this->getDataGenerator()->create_module('quiz', $bare);
        $this->assertSame([], $this->stored((int)$before->id));

        set_config('defaultlaunch', 1, 'quizaccess_seb_autologin');
        $new = $this->getDataGenerator()->create_module('quiz', $bare);
        $this->assertSame([1, 0], $this->stored((int)$new->id));
        $off = $this->getDataGenerator()->create_module('quiz', $bare + ['sebautologinenabled' => 0]);
        $this->assertSame([], $this->stored((int)$off->id));
    }

    /**
     * Saving without the fields keeps the stored values.
     */
    public function test_missing_fields_keep_values(): void {
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY);
        \quizaccess_seb_autologin::save_settings((object)['id' => $quiz->id]);
        $this->assertSame([1, 1], $this->stored((int)$quiz->id));
        \quizaccess_seb_autologin::save_settings((object)['id' => $quiz->id, 'sebautologinenabled' => 0]);
        $this->assertSame([0, 1], $this->stored((int)$quiz->id));

        \quizaccess_seb_autologin::delete_settings((object)['id' => $quiz->id]);
        $this->assertSame([], $this->stored((int)$quiz->id));
    }

    /**
     * Only students of quizzes with a matching SEB mode get the launch button.
     */
    public function test_launch_button(): void {
        global $PAGE;
        $describe = function (\stdClass $quiz, \stdClass $user): string {
            $this->setUser($user);
            $quizobj = quiz_settings::create($quiz->id, $user->id);
            $rule = \quizaccess_seb_autologin::make($quizobj, time(), false);
            return $rule ? $rule->description() : '';
        };
        $manual = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY);
        $client = $this->create_quiz(settings_provider::USE_SEB_CLIENT_CONFIG);
        $noseb = $this->create_quiz(settings_provider::USE_SEB_NO);
        $PAGE->set_url('/mod/quiz/view.php', ['id' => $manual->cmid]);

        $this->assertNotSame('', $describe($manual, $this->student));
        $this->assertSame('', $describe($client, $this->student));
        $this->assertSame('', $describe($noseb, $this->student));
        $this->assertSame('', $describe($manual, get_admin()));
        set_config('enabled', 0, 'quizaccess_seb_autologin');
        $this->assertSame('', $describe($manual, $this->student));
    }

    /**
     * Duplicating a quiz, which is a backup and restore, keeps the settings.
     */
    public function test_backup_and_restore(): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY, ['sebautologinportal' => 0]);
        if (method_exists(\core_courseformat\local\cmactions::class, 'duplicate')) {
            $copy = \core_courseformat\formatactions::cm($this->course->id)->duplicate((int)$quiz->cmid);
        } else {
            // Moodle 5.1 and earlier.
            $copy = duplicate_module($this->course, get_fast_modinfo($this->course)->get_cm($quiz->cmid));
        }
        $this->assertSame([1, 0], $this->stored((int)$copy->instance));
    }

    /**
     * Launch keys are found, exported and deleted per user.
     */
    public function test_privacy(): void {
        global $DB;
        $userid = (int)$this->student->id;
        key_manager::mint($userid, 7, 60, null);
        key_manager::mint((int)get_admin()->id, 7, 60, null);

        $contexts = provider::get_contexts_for_userid($userid);
        $this->assertEquals([\core\context\user::instance($userid)->id], $contexts->get_contextids());
        $approved = new approved_contextlist($this->student, 'quizaccess_seb_autologin', $contexts->get_contextids());
        provider::export_user_data($approved);
        provider::delete_data_for_user($approved);
        $this->assertSame(0, $DB->count_records('user_private_key', ['userid' => $userid]));
        $this->assertSame(1, $DB->count_records('user_private_key', ['userid' => get_admin()->id]));
    }

    /**
     * The upgrade replaces the stored 2.1.0 key times, which broke SEB for Windows, but no other choice.
     */
    public function test_upgrade_replaces_short_key_times(): void {
        global $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once(__DIR__ . '/../db/upgrade.php');
        set_config('redeemgrace', 10, 'quizaccess_seb_autologin');
        set_config('launchkeylifetime', 120, 'quizaccess_seb_autologin');
        set_config('version', 2026121400, 'quizaccess_seb_autologin');
        xmldb_quizaccess_seb_autologin_upgrade(2026121400);
        $this->assertSame(300, local\settings::redeem_grace());
        $this->assertSame(120, local\settings::launch_lifetime());
    }

    /**
     * The scheduled task removes expired keys and reports it.
     */
    public function test_cleanup_task(): void {
        global $DB;
        create_user_key(key_manager::SCRIPT, $this->student->id, 7, null, time() - 10);
        $events = $this->redirectEvents();
        $this->expectOutputRegex('/Deleted 1 expired/');
        (new task\purge_expired_keys())->execute();
        $this->assertSame(0, $DB->count_records('user_private_key', ['script' => key_manager::SCRIPT]));
        $this->assertCount(1, $events->get_events());
    }
}

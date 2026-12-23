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
 * Tests of the exam portal web service.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\external;

use core_external\external_api;
use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_seb\settings_provider;
use quizaccess_seb_autologin\autologin_testcase;
use quizaccess_seb_autologin\local\key_manager;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../autologin_testcase.php');

#[CoversClass(\quizaccess_seb_autologin\external\get_seb_config::class)]
#[CoversClass(\quizaccess_seb_autologin\local\seb_config_builder::class)]
#[CoversClass(\quizaccess_seb_autologin\local\user_guard::class)]
#[CoversClass(\quizaccess_seb_autologin\local\quiz_state::class)]
#[CoversClass(\quizaccess_seb_autologin\local\launch_urls::class)]
/**
 * Tests of the exam portal web service.
 *
 * @covers \quizaccess_seb_autologin\external\get_seb_config
 * @covers \quizaccess_seb_autologin\local\seb_config_builder
 * @covers \quizaccess_seb_autologin\local\user_guard
 * @covers \quizaccess_seb_autologin\local\quiz_state
 * @covers \quizaccess_seb_autologin\local\launch_urls
 */
final class get_seb_config_test extends autologin_testcase {
    /**
     * Call the web service as it is called from outside.
     *
     * @param int $cmid Course module id.
     * @param string $username Student identifier.
     * @param string $ipaddress Student address.
     * @return array
     */
    private function launch(int $cmid, string $username = 'muller', string $ipaddress = ''): array {
        return external_api::clean_returnvalue(
            get_seb_config::execute_returns(),
            get_seb_config::execute($cmid, $username, $ipaddress)
        );
    }

    /**
     * The launch link carries a key that signs in exactly this student.
     */
    public function test_launch_link(): void {
        global $DB;
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY);
        $events = $this->redirectEvents();
        $result = $this->launch((int)$quiz->cmid, 'Muller', '203.0.113.5');

        $this->assertStringStartsWith(
            'sebs://www.example.com/moodle/mod/quiz/accessrule/seb_autologin/autologin.php?',
            $result['launchurl']
        );
        parse_str(parse_url(str_replace('sebs://', 'https://', $result['launchurl']), PHP_URL_QUERY), $query);
        $this->assertEquals([$quiz->cmid, $this->student->id, 'config'], [$query['id'], $query['userid'], $query['next']]);
        $record = $DB->get_record('user_private_key', ['value' => $query['key']], '*', MUST_EXIST);
        $this->assertSame('203.0.113.5', $record->iprestriction);
        $this->assertEquals($result['expiresat'], $record->validuntil);

        // The configuration file starts with the same key and tells the portal about the changed Config Key.
        $this->assertStringContainsString('key=' . $query['key'] . '&amp;next=quiz', $result['sebxml']);
        $this->assertSame(['configkeychanged'], array_column($result['warnings'], 'warningcode'));

        $names = array_map('get_class', $events->get_events());
        $this->assertContains(\quizaccess_seb_autologin\event\portal_launch_created::class, $names);
    }

    /**
     * Quizzes in client configuration mode only get a configuration file.
     */
    public function test_client_configuration(): void {
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CLIENT_CONFIG);
        $result = $this->launch((int)$quiz->cmid);
        $this->assertSame('', $result['launchurl']);
        $this->assertStringContainsString('autologin.php?id=' . $quiz->cmid, $result['sebxml']);

        set_config('portaldelivery', 'link', 'quizaccess_seb_autologin');
        $this->assert_refused('error:nodelivery', fn() => $this->launch((int)$quiz->cmid));
    }

    /**
     * An accent or a different case must never lead to another person.
     */
    public function test_identifier_matches_exactly_one_account(): void {
        global $DB;
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY);
        $this->assert_refused('error:usernotfound', fn() => $this->launch((int)$quiz->cmid, 'müller'));
        $this->assert_refused('error:usernotfound', fn() => $this->launch((int)$quiz->cmid, ''));

        set_config('portaluserfield', 'email', 'quizaccess_seb_autologin');
        $DB->set_field('user', 'email', 'Lena.Muller@example.com', ['id' => $this->student->id]);
        $this->assertNotEmpty($this->launch((int)$quiz->cmid, 'lena.muller@EXAMPLE.com')['launchurl']);
        $this->assert_refused('error:usernotfound', fn() => $this->launch((int)$quiz->cmid, 'lena.müller@example.com'));
        $this->getDataGenerator()->create_user(['email' => 'lena.muller@example.com']);
        $this->assert_refused('error:usernotfound', fn() => $this->launch((int)$quiz->cmid, 'lena.muller@example.com'));

        set_config('portaluserfield', 'idnumber', 'quizaccess_seb_autologin');
        $DB->set_field('user', 'idnumber', 'A-17', ['id' => $this->student->id]);
        $this->assertNotEmpty($this->launch((int)$quiz->cmid, 'A-17')['launchurl']);
        $this->assert_refused('error:usernotfound', fn() => $this->launch((int)$quiz->cmid, 'a-17'));
    }

    /**
     * Accounts that must sign in themselves are refused, and no key is created.
     */
    public function test_refused_accounts(): void {
        global $DB;
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY);
        $cmid = (int)$quiz->cmid;
        $generator = $this->getDataGenerator();

        $this->assert_refused('error:privileged', fn() => $this->launch($cmid, 'admin'));
        $generator->create_user(['username' => 'outsider']);
        $this->assert_refused('error:noquizaccess', fn() => $this->launch($cmid, 'outsider'));
        $generator->create_and_enrol($this->course, 'editingteacher', ['username' => 'teacher']);
        $this->assert_refused('error:noquizaccess', fn() => $this->launch($cmid, 'teacher'));

        // A student who also teaches here signs in manually.
        $both = $generator->create_and_enrol($this->course, 'student', ['username' => 'both']);
        role_assign(
            $DB->get_field('role', 'id', ['shortname' => 'teacher']),
            $both->id,
            \core\context\course::instance($this->course->id)->id
        );
        $this->assert_refused('error:rolenotallowed', fn() => $this->launch($cmid, 'both'));

        $generator->create_and_enrol($this->course, 'student', ['username' => 'suspended', 'suspended' => 1]);
        $this->assert_refused('error:usernotactive', fn() => $this->launch($cmid, 'suspended'));
        $inactive = $generator->create_user(['username' => 'inactive']);
        $generator->enrol_user($inactive->id, $this->course->id, 'student', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->assert_refused('error:noquizaccess', fn() => $this->launch($cmid, 'inactive'));

        $this->assertSame(0, $DB->count_records('user_private_key', ['script' => key_manager::SCRIPT]));
    }

    /**
     * Custom roles that can attempt the quiz work without configuration.
     */
    public function test_custom_student_role(): void {
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY);
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'examinee']);
        assign_capability('mod/quiz:attempt', CAP_ALLOW, $roleid, \core\context\system::instance()->id);
        assign_capability('mod/quiz:view', CAP_ALLOW, $roleid, \core\context\system::instance()->id);
        $user = $this->getDataGenerator()->create_user(['username' => 'examinee']);
        $this->getDataGenerator()->enrol_user($user->id, $this->course->id, 'examinee');
        $this->assertNotEmpty($this->launch((int)$quiz->cmid, 'examinee')['launchurl']);
    }

    /**
     * The site switch, the quiz switch, the SEB mode, https and the capability all have to allow the launch.
     */
    public function test_refused_requests(): void {
        global $CFG;
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY);
        $cmid = (int)$quiz->cmid;

        $off = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY, ['sebautologinportal' => 0]);
        $this->assert_refused('error:portalnotenabled', fn() => $this->launch((int)$off->cmid));
        $noseb = $this->create_quiz(settings_provider::USE_SEB_NO);
        $this->assert_refused('error:portalnotenabled', fn() => $this->launch((int)$noseb->cmid));
        $this->assert_refused('invalidparameter', fn() => $this->launch($cmid, 'muller', '203.0.113.0/24'));

        $CFG->wwwroot = 'http://www.example.com/moodle';
        $this->assert_refused('error:httpsrequired', fn() => $this->launch($cmid));
        $CFG->wwwroot = 'https://www.example.com/moodle';

        set_config('portalenabled', 0, 'quizaccess_seb_autologin');
        $this->assert_refused('error:portaldisabled', fn() => $this->launch($cmid));
        set_config('portalenabled', 1, 'quizaccess_seb_autologin');

        $this->setUser($this->student);
        $this->assert_refused('nopermissions', fn() => $this->launch($cmid));
    }
}

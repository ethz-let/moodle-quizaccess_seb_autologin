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
 * Tests of the exam portal account.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_seb\settings_provider;
use quizaccess_seb_autologin\autologin_testcase;
use quizaccess_seb_autologin\external\get_seb_config;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../autologin_testcase.php');

#[CoversClass(\quizaccess_seb_autologin\local\portal_setup::class)]
/**
 * Tests of the exam portal account.
 *
 * @covers \quizaccess_seb_autologin\local\portal_setup
 */
final class portal_setup_test extends autologin_testcase {
    /**
     * The set-up is complete, repeatable and gives the account just enough rights.
     */
    public function test_setup(): void {
        $quiz = $this->create_quiz(settings_provider::USE_SEB_CONFIG_MANUALLY);
        $token = portal_setup::setup('10.0.0.1');
        $this->assertNotEmpty($token);
        $this->assertTrue(portal_setup::is_complete(portal_setup::status()));
        $this->assertNull(portal_setup::setup('10.0.0.1'));

        $user = portal_setup::get_user();
        $this->assertFalse(is_siteadmin($user->id));
        $this->assertTrue(user_guard::is_privileged((int)$user->id));
        $this->setUser($user);
        $this->assertNotEmpty(get_seb_config::execute((int)$quiz->cmid, 'muller')['launchurl']);
    }

    /**
     * A new address applies to the account and its token, or the portal would be locked out.
     */
    public function test_changed_address(): void {
        portal_setup::setup('10.0.0.1');
        portal_setup::setup('10.0.0.2');
        $status = portal_setup::status();
        $this->assertSame('10.0.0.2', $status->authorised->iprestriction);
        $this->assertSame('10.0.0.2', $status->tokens[0]->iprestriction);

        $old = $status->tokens[0]->token;
        $new = portal_setup::regenerate_token('10.0.0.3');
        $status = portal_setup::status();
        $this->assertNotSame($old, $new);
        $this->assertCount(1, $status->tokens);
        $this->assertSame('10.0.0.3', $status->authorised->iprestriction);
        $this->assertSame('10.0.0.3', $status->tokens[0]->iprestriction);
    }

    /**
     * Revoking and uninstalling leave no access behind.
     */
    public function test_removal(): void {
        portal_setup::setup('');
        portal_setup::revoke_tokens();
        $this->assertCount(0, portal_setup::status()->tokens);
        portal_setup::remove_all();
        $this->assertNull(portal_setup::get_user());
        $this->assertNull(portal_setup::get_role());
    }
}

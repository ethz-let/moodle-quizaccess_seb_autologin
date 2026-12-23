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
 * Tests of the launch keys.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

use PHPUnit\Framework\Attributes\CoversClass;
use quizaccess_seb_autologin\autologin_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../autologin_testcase.php');

#[CoversClass(\quizaccess_seb_autologin\local\key_manager::class)]
/**
 * Tests of the launch keys.
 *
 * @covers \quizaccess_seb_autologin\local\key_manager
 */
final class key_manager_test extends autologin_testcase {
    /**
     * SEB for Windows presents the key several times while it starts, and its browser is the last one.
     */
    public function test_key_survives_the_start_of_seb(): void {
        global $DB;
        $userid = (int)$this->student->id;
        $minted = key_manager::mint($userid, 7, settings::launch_lifetime(), null);

        key_manager::redeem($minted->key, 7, $userid);
        $record = $DB->get_record('user_private_key', ['value' => $minted->key], '*', MUST_EXIST);
        $this->assertGreaterThanOrEqual(time() + 120, (int)$record->validuntil);
        $this->assertLessThan($minted->validuntil, (int)$record->validuntil);

        // Later requests never extend the window.
        $DB->set_field('user_private_key', 'validuntil', time() + 30, ['id' => $record->id]);
        key_manager::redeem($minted->key, 7, $userid);
        $this->assertLessThanOrEqual(time() + 30, (int)$DB->get_field('user_private_key', 'validuntil', ['id' => $record->id]));
    }

    /**
     * Without a grace period a key works once.
     */
    public function test_strict_single_use(): void {
        set_config('redeemgrace', 0, 'quizaccess_seb_autologin');
        $userid = (int)$this->student->id;
        $minted = key_manager::mint($userid, 7, 60, null);
        key_manager::redeem($minted->key, 7, $userid);
        $this->assert_refused('error:invalidkey', fn() => key_manager::redeem($minted->key, 7, $userid));
    }

    /**
     * A key is bound to its user, quiz, address and lifetime.
     */
    public function test_refusals(): void {
        global $DB;
        $userid = (int)$this->student->id;
        $key = key_manager::mint($userid, 7, 60, null)->key;
        $this->assert_refused('error:invalidkey', fn() => key_manager::redeem('unknown', 7, $userid));
        $this->assert_refused('error:invalidkey', fn() => key_manager::redeem($key, 8, $userid));
        $this->assert_refused('error:keymismatch', fn() => key_manager::redeem($key, 7, $userid + 1));

        $bound = key_manager::mint($userid, 7, 60, '203.0.113.5')->key;
        $this->assert_refused('error:ipmismatch', fn() => key_manager::redeem($bound, 7, $userid));

        $DB->set_field('user_private_key', 'validuntil', time() - 1, ['value' => $key]);
        $this->assert_refused('error:expiredkey', fn() => key_manager::redeem($key, 7, $userid));
    }

    /**
     * Keys of other scripts are neither accepted nor deleted.
     */
    public function test_other_scripts_are_untouched(): void {
        global $DB;
        $userid = (int)$this->student->id;
        $foreign = create_user_key('tool_mobile', $userid, 7, null, time() - 10);
        $this->assert_refused('error:invalidkey', fn() => key_manager::redeem($foreign, 7, $userid));
        create_user_key(key_manager::SCRIPT, $userid, 7, null, time() - 10);
        $this->assertSame(1, key_manager::purge_expired());
        $this->assertTrue($DB->record_exists('user_private_key', ['value' => $foreign]));
    }

    /**
     * Older keys stay valid, up to a limit.
     */
    public function test_pending_keys_are_limited(): void {
        global $DB;
        $userid = (int)$this->student->id;
        $keys = [];
        for ($i = 0; $i < key_manager::MAX_PENDING + 2; $i++) {
            $keys[] = key_manager::mint($userid, 7, 60, null)->key;
        }
        $this->assertSame(key_manager::MAX_PENDING, $DB->count_records('user_private_key', ['userid' => $userid]));
        $this->assert_refused('error:invalidkey', fn() => key_manager::redeem($keys[0], 7, $userid));
        $this->assertSame($userid, key_manager::redeem($keys[3], 7, $userid)->userid);
    }
}

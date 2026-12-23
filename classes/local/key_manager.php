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
 * Mint and redeem short-lived SEB auto-login keys.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

use stdClass;

/**
 * Mint and redeem short-lived SEB auto-login keys.
 *
 * Keys live in the core user_private_key table, bound to the user and to the quiz course module
 * (instance column), with an expiry and an optional IP restriction. Both launch modes share them.
 */
final class key_manager {
    /** Script name of the keys in user_private_key. */
    public const SCRIPT = 'quizaccess_seb_autologin';

    /** Pending keys kept per user; older ones are dropped when a new key is created. */
    public const MAX_PENDING = 5;

    /**
     * Create a key for a user and quiz.
     *
     * Earlier keys that are still valid are kept, so a double click or a slow SEB start never invalidates
     * the key SEB is about to use. Expired keys of the user are removed and at most MAX_PENDING stay.
     *
     * @param int $userid The student.
     * @param int $cmid The quiz course module.
     * @param int $lifetime Validity in seconds.
     * @param string|null $iprestriction Address or subnet the key is bound to, null for none.
     * @return stdClass With key (string) and validuntil (int).
     */
    public static function mint(int $userid, int $cmid, int $lifetime, ?string $iprestriction): stdClass {
        global $DB;

        $now = time();
        $DB->delete_records_select(
            'user_private_key',
            'script = :script AND userid = :userid AND validuntil > 0 AND validuntil < :now',
            ['script' => self::SCRIPT, 'userid' => $userid, 'now' => $now]
        );
        $pending = $DB->get_fieldset_sql(
            'SELECT id FROM {user_private_key} WHERE script = :script AND userid = :userid ORDER BY id DESC',
            ['script' => self::SCRIPT, 'userid' => $userid]
        );
        $surplus = array_slice($pending, self::MAX_PENDING - 1);
        if ($surplus) {
            $DB->delete_records_list('user_private_key', 'id', $surplus);
        }

        $validuntil = $now + $lifetime;
        $key = create_user_key(self::SCRIPT, $userid, $cmid, $iprestriction ?: null, $validuntil);
        return (object)['key' => $key, 'validuntil' => $validuntil];
    }

    /**
     * Validate a key and mark it used.
     *
     * A used key is deleted, or, when a grace period is configured, its expiry is shortened to that period
     * so a duplicate request from Safe Exam Browser still works while a later replay does not.
     *
     * @param string $key The key value.
     * @param int $cmid The course module the key must be bound to.
     * @param int $userid The user the key must belong to.
     * @return stdClass The user_private_key record.
     * @throws \core\exception\moodle_exception With a reason code from {@see autologin_failed}.
     */
    public static function redeem(string $key, int $cmid, int $userid): stdClass {
        global $DB;

        $record = $DB->get_record('user_private_key', ['script' => self::SCRIPT, 'value' => $key, 'instance' => $cmid]);
        if (!$record) {
            throw new \core\exception\moodle_exception('error:invalidkey', 'quizaccess_seb_autologin');
        }
        $record->id = (int)$record->id;
        $record->userid = (int)$record->userid;
        $record->validuntil = (int)$record->validuntil;

        if ($record->userid !== $userid) {
            throw new \core\exception\moodle_exception('error:keymismatch', 'quizaccess_seb_autologin');
        }

        $now = time();
        if ($record->validuntil > 0 && $record->validuntil < $now) {
            $DB->delete_records('user_private_key', ['id' => $record->id]);
            throw new \core\exception\moodle_exception('error:expiredkey', 'quizaccess_seb_autologin');
        }

        if (!empty($record->iprestriction)) {
            $remoteaddr = getremoteaddr(null);
            if (empty($remoteaddr) || !address_in_subnet($remoteaddr, $record->iprestriction)) {
                throw new \core\exception\moodle_exception('error:ipmismatch', 'quizaccess_seb_autologin');
            }
        }

        $grace = settings::redeem_grace();
        if ($grace === 0) {
            $DB->delete_records('user_private_key', ['id' => $record->id]);
        } else if ($record->validuntil === 0 || $record->validuntil > $now + $grace) {
            $DB->set_field('user_private_key', 'validuntil', $now + $grace, ['id' => $record->id]);
        }

        return $record;
    }

    /**
     * Delete the keys that have expired.
     *
     * @return int Number of keys deleted.
     */
    public static function purge_expired(): int {
        global $DB;

        $select = 'script = :script AND validuntil > 0 AND validuntil < :now';
        $params = ['script' => self::SCRIPT, 'now' => time()];
        $count = $DB->count_records_select('user_private_key', $select, $params);
        if ($count > 0) {
            $DB->delete_records_select('user_private_key', $select, $params);
        }
        return $count;
    }
}

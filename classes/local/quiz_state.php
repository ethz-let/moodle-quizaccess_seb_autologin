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
 * Per-quiz state shared by the launch endpoints and the web service.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_seb_autologin\local;

use quizaccess_seb\seb_quiz_settings;
use quizaccess_seb\settings_provider;

/**
 * Per-quiz state shared by the launch endpoints and the web service.
 */
final class quiz_state {
    /** SEB modes in which Moodle serves the configuration file, so the launch link flow works. */
    public const CONFIG_MODES = [
        settings_provider::USE_SEB_CONFIG_MANUALLY,
        settings_provider::USE_SEB_TEMPLATE,
        settings_provider::USE_SEB_UPLOAD_CONFIG,
    ];

    /** @var int Quiz id. */
    public readonly int $quizid;

    /** @var bool Auto-login from the quiz page (mode 1) is enabled. */
    public readonly bool $launchenabled;

    /** @var bool Exam portals may request launches (mode 2). */
    public readonly bool $portalenabled;

    /** @var int How the quiz uses SEB, one of the settings_provider::USE_SEB_* constants. */
    public readonly int $sebmode;

    /**
     * Constructor.
     *
     * @param int $quizid Quiz id.
     * @param bool $launchenabled Mode 1 enabled.
     * @param bool $portalenabled Mode 2 enabled.
     * @param int $sebmode SEB usage of the quiz.
     */
    public function __construct(int $quizid, bool $launchenabled, bool $portalenabled, int $sebmode) {
        $this->quizid = $quizid;
        $this->launchenabled = $launchenabled;
        $this->portalenabled = $portalenabled;
        $this->sebmode = $sebmode;
    }

    /**
     * Load the state of a quiz.
     *
     * @param int $quizid Quiz id.
     * @return self
     */
    public static function load(int $quizid): self {
        global $DB;

        $record = $DB->get_record('quizaccess_seb_autologin', ['sebautologinquizid' => $quizid]);
        $sebsettings = seb_quiz_settings::get_by_quiz_id($quizid);
        $sebmode = $sebsettings ? (int)$sebsettings->get('requiresafeexambrowser') : settings_provider::USE_SEB_NO;

        return new self(
            $quizid,
            !empty($record->sebautologinenabled),
            !empty($record->sebautologinportal),
            $sebmode
        );
    }

    /**
     * Whether Moodle serves a SEB configuration file for this quiz.
     *
     * @return bool
     */
    public function serves_config(): bool {
        return in_array($this->sebmode, self::CONFIG_MODES, true);
    }

    /**
     * Whether students can launch SEB with auto-login from the quiz page.
     *
     * @return bool
     */
    public function launch_available(): bool {
        return settings::launch_enabled() && $this->launchenabled && $this->serves_config();
    }

    /**
     * Whether an exam portal may request launches for this quiz.
     *
     * @return bool
     */
    public function portal_available(): bool {
        return settings::portal_enabled() && $this->portalenabled
            && $this->sebmode !== settings_provider::USE_SEB_NO;
    }
}

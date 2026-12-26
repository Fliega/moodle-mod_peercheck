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

namespace mod_peercheck\external;

use core_external\external_function_parameters;
use core_external\external_single_structure;
use mod_peercheck\local\submissions;

/**
 * Hands in a response.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_response extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return self::response_parameters();
    }

    /**
     * Hands in a response.
     *
     * @param int $cmid
     * @param string $headline
     * @param string $content
     * @param int|null $confidencepct
     * @param int $draftseconds
     * @param int $pasteflags
     * @return array
     */
    public static function execute(
        int $cmid,
        string $headline,
        string $content,
        ?int $confidencepct = null,
        int $draftseconds = 0,
        int $pasteflags = 0
    ): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'headline' => $headline,
            'content' => $content,
            'confidencepct' => $confidencepct,
            'draftseconds' => $draftseconds,
            'pasteflags' => $pasteflags,
        ]);
        $activity = self::activity($params['cmid'], 'mod/peercheck:submit');
        (new submissions($activity, (int) $USER->id))->submit((object) $params);
        return ['done' => true];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return self::done_structure();
    }
}

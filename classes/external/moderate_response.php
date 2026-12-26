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
use core_external\external_value;
use mod_peercheck\local\alias;
use mod_peercheck\local\moderation;

/**
 * Picks, hides or shows a response, or closes its reports.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class moderate_response extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => self::cmid(),
            'token' => new external_value(PARAM_INT, 'Number of the response on the page'),
            'action' => new external_value(PARAM_ALPHA, 'pick, unpick, hide, show or clearflags'),
        ]);
    }

    /**
     * Picks, hides or shows a response, or closes its reports.
     *
     * @param int $cmid
     * @param int $token
     * @param string $action
     * @return array
     */
    public static function execute(int $cmid, int $token, string $action): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'token' => $token,
            'action' => $action,
        ]);
        $activity = self::activity($params['cmid'], 'mod/peercheck:moderate');
        (new moderation($activity, (int) $USER->id))->act(alias::resolve($activity->id, $params['token']), $params['action']);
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

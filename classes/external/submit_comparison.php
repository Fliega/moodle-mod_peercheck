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
use mod_peercheck\local\comparisons;

/**
 * Stores the vote on a pair.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_comparison extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => self::cmid(),
            'comparisonid' => new external_value(PARAM_INT, 'Pair'),
            'winner' => new external_value(PARAM_INT, 'Preferred response'),
            'rationale' => new external_value(PARAM_RAW, 'Reason'),
            'chip' => new external_value(PARAM_ALPHA, 'Beginning of the sentence, in the mode for schools'),
        ]);
    }

    /**
     * Stores the vote on a pair.
     *
     * @param int $cmid
     * @param int $comparisonid
     * @param int $winner
     * @param string $rationale
     * @param string $chip
     * @return array
     */
    public static function execute(
        int $cmid,
        int $comparisonid,
        int $winner,
        string $rationale,
        string $chip
    ): array {
        global $USER;
        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'comparisonid' => $comparisonid,
            'winner' => $winner,
            'rationale' => $rationale,
            'chip' => $chip,
        ]);
        $activity = self::activity($params['cmid'], 'mod/peercheck:submit');
        (new comparisons($activity, (int) $USER->id))->decide(
            $params['comparisonid'],
            alias::resolve($activity->id, $params['winner']),
            $params['rationale'],
            $params['chip']
        );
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

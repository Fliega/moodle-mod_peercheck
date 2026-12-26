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

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_peercheck\local\activity;
use mod_peercheck\local\text;

/**
 * Shared parts of the web services.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base extends external_api {
    /**
     * Checks access and loads the activity.
     *
     * @param int $cmid
     * @param string $capability
     * @return activity
     */
    protected static function activity(int $cmid, string $capability): activity {
        $activity = activity::from_cmid($cmid);
        self::validate_context($activity->context);
        require_capability('mod/peercheck:view', $activity->context);
        require_capability($capability, $activity->context);
        return $activity;
    }

    /**
     * Description of the course module id.
     *
     * @return external_value
     */
    protected static function cmid(): external_value {
        return new external_value(PARAM_INT, 'Course module id');
    }

    /**
     * Description of a response while it is written.
     *
     * @return external_function_parameters
     */
    protected static function response_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => self::cmid(),
            'headline' => new external_value(PARAM_RAW, 'Key takeaway, at most ' . text::MAX_HEADLINE . ' characters'),
            'content' => new external_value(PARAM_RAW, 'Response in Markdown'),
            'confidencepct' => new external_value(PARAM_INT, 'Confidence in percent', VALUE_DEFAULT, null, NULL_ALLOWED),
            'draftseconds' => new external_value(PARAM_INT, 'Seconds spent on writing', VALUE_DEFAULT, 0),
            'pasteflags' => new external_value(PARAM_INT, 'Number of large pastes', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Description of a result without data.
     *
     * @return external_single_structure
     */
    protected static function done_structure(): external_single_structure {
        return new external_single_structure(['done' => new external_value(PARAM_BOOL, 'Always true')]);
    }
}

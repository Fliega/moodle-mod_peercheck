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

declare(strict_types=1);

namespace mod_peercheck\completion;

use mod_peercheck\local\activity;
use mod_peercheck\local\progress;

/**
 * Condition for completion: response handed in and all pairs decided.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class custom_completion extends \core_completion\activity_custom_completion {
    /**
     * State of the condition.
     *
     * @param string $rule
     * @return int
     */
    public function get_state(string $rule): int {
        $this->validate_rule($rule);
        $progress = new progress(activity::from_cmid((int) $this->cm->id), (int) $this->userid);
        return $progress->is_unlocked() ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Names of the conditions.
     *
     * @return string[]
     */
    public static function get_defined_custom_rules(): array {
        return ['completionsubmitandreview'];
    }

    /**
     * What learners read about the conditions.
     *
     * @return string[]
     */
    public function get_custom_rule_descriptions(): array {
        return ['completionsubmitandreview' => get_string('completiondetail:submitandreview', 'mod_peercheck')];
    }

    /**
     * Order in which all conditions are shown.
     *
     * @return string[]
     */
    public function get_sort_order(): array {
        return ['completionview', 'completionsubmitandreview', 'completionusegrade', 'completionpassgrade'];
    }
}

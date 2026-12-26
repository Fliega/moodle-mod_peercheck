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

namespace mod_peercheck\task;

use mod_peercheck\local\activity;
use mod_peercheck\local\recalculation;

/**
 * Calculates ratings and grades of activities with new votes, and of those that have ended.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class recalculate extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_recalculate', 'mod_peercheck');
    }

    /**
     * Runs the task. A problem in one activity does not stop the others.
     */
    public function execute(): void {
        foreach (recalculation::due() as $record) {
            $activity = activity::from_record($record);
            if (!$activity) {
                continue;
            }
            try {
                (new recalculation($activity))->run();
                mtrace("PeerCheck activity {$record->id}: calculated.");
            } catch (\Throwable $e) {
                mtrace("PeerCheck activity {$record->id}: " . $e->getMessage());
                debugging($e->getMessage(), DEBUG_DEVELOPER, $e->getTrace());
            }
        }
    }
}

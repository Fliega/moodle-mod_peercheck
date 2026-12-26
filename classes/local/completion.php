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

namespace mod_peercheck\local;

/**
 * Tells Moodle when a learner has met the condition for completion.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class completion {
    /**
     * Checks the condition of one person again.
     *
     * @param activity $activity
     * @param int $userid
     */
    public static function update(activity $activity, int $userid): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $info = new \completion_info(get_course($activity->record->course));
        if ($activity->record->completionsubmitandreview && $info->is_enabled($activity->cm) == COMPLETION_TRACKING_AUTOMATIC) {
            $info->update_state($activity->cm, COMPLETION_COMPLETE, $userid);
        }
    }
}

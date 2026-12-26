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

namespace mod_peercheck\output;

use mod_peercheck\local\activity;
use mod_peercheck\local\interactions;
use mod_peercheck\local\pool;

/**
 * Figures for teachers.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overview {
    /**
     * Overview for one teacher.
     *
     * @param activity $activity
     * @param int $userid
     */
    public function __construct(
        /** @var activity */
        private readonly activity $activity,
        /** @var int */
        private readonly int $userid
    ) {
    }

    /**
     * Data for the figures at the top.
     *
     * @return array
     */
    public function export(): array {
        global $DB;
        $pool = new pool($this->activity, $this->userid);
        [$enrolled, $params] = get_enrolled_sql($this->activity->context, 'mod/peercheck:submit', 0, true);
        [$sql, $poolparams] = $pool->sql('e.id');
        $learners = $DB->count_records_sql("SELECT COUNT(1) FROM ($enrolled) e WHERE $sql", $params + $poolparams);

        [$sql, $poolparams] = $pool->sql('s.userid');
        $own = ['peercheckid' => $this->activity->id];
        $responses = $DB->count_records_sql(
            "SELECT COUNT(1) FROM {peercheck_submissions} s WHERE s.peercheckid = :peercheckid AND s.submitted = 1 AND $sql",
            $own + $poolparams
        );
        [$sql, $poolparams] = $pool->sql('c.reviewerid');
        $votes = $DB->count_records_sql(
            "SELECT COUNT(1) FROM {peercheck_comparisons} c WHERE c.peercheckid = :peercheckid AND c.timedecided > 0 AND $sql",
            $own + $poolparams
        );
        [$sql, $poolparams] = $pool->sql('s.userid');
        $flagged = $DB->count_records_sql(
            "SELECT COUNT(DISTINCT s.id)
               FROM {peercheck_submissions} s
               JOIN {peercheck_interactions} i ON i.submissionid = s.id AND i.type = :flag
              WHERE s.peercheckid = :peercheckid AND $sql",
            $own + $poolparams + ['flag' => interactions::FLAG]
        );
        return [
            'learners' => $learners,
            'responses' => $responses,
            'percent' => $learners ? min(100, (int) round(100 * $responses / $learners)) : 0,
            'votes' => $votes,
            'flagged' => $flagged,
            'moderate' => has_capability('mod/peercheck:moderate', $this->activity->context, $this->userid),
            'reporturl' => (new \core\url('/mod/peercheck/report.php', ['id' => $this->activity->cm->id]))->out(false),
            'packurl' => (new \core\url('/mod/peercheck/studypack.php', ['id' => $this->activity->cm->id]))->out(false),
            'hasresponses' => $responses > 0,
        ] + $this->ranking();
    }

    /**
     * How far the ranking can be trusted.
     *
     * @return array
     */
    private function ranking(): array {
        $value = $this->activity->record->reliability;
        $level = match (true) {
            $value === null => 'none',
            $value >= 0.7 => 'good',
            $value >= 0.4 => 'fair',
            default => 'low',
        };
        $calculated = (int) $this->activity->record->timecalculated;
        return [
            'reliability' => $value === null ? '-' : format_float((float) $value, 2),
            'reliabilitytext' => get_string('reliability_' . $level, 'mod_peercheck'),
            'calculated' => $calculated ? get_string('calculated', 'mod_peercheck', userdate($calculated)) : '',
        ];
    }
}

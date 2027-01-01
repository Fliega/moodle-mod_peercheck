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
 * Calculates ratings, influence, positions and grades from all votes of an activity.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class recalculation {
    /** @var int Start of this calculation */
    private readonly int $now;

    /**
     * Calculation for one activity.
     *
     * @param activity $activity
     */
    public function __construct(
        /** @var activity */
        private readonly activity $activity
    ) {
        $this->now = activity::now();
    }

    /**
     * Activities with new votes or responses, and those that have ended since.
     *
     * @return \stdClass[] Rows of the activities
     */
    public static function due(): array {
        global $DB;
        return $DB->get_records_sql(
            'SELECT p.*
               FROM {peercheck} p
              WHERE (p.timeclose > 0 AND p.timeclose <= :now AND p.timefinalised = 0)
                 OR (p.timesubmitclose > 0 AND p.timesubmitclose <= :now2 AND p.timecalculated < p.timesubmitclose)
                 OR EXISTS (SELECT 1 FROM {peercheck_comparisons} c
                             WHERE c.peercheckid = p.id AND c.timedecided > 0 AND c.timedecided >= p.timecalculated)
                 OR EXISTS (SELECT 1 FROM {peercheck_submissions} s
                             WHERE s.peercheckid = p.id AND s.submitted = 1 AND s.timesubmitted >= p.timecalculated)
           ORDER BY p.id',
            ['now' => activity::now(), 'now2' => activity::now()]
        );
    }

    /**
     * Calculates everything. Grades are written once the activity is over, or each time if it has no end.
     */
    public function run(): void {
        global $DB;
        $lock = $this->activity->lock('calculation');
        try {
            $votes = $this->votes();
            $agreement = rating::agreement($votes);
            $weights = array_map([rating::class, 'weight'], $agreement);
            $cohort = new cohort($this->activity);
            $this->store($cohort, $votes, $agreement, $weights);

            $final = !$this->activity->record->timeclose || $this->activity->has_closed();
            $update = [
                'reliability' => rating::reliability($votes, $weights),
                'timecalculated' => $this->now,
                'timefinalised' => $final ? $this->now : 0,
            ];
            $DB->update_record('peercheck', ['id' => $this->activity->id] + $update);
            foreach ($update as $field => $value) {
                $this->activity->record->$field = $value;
            }
        } finally {
            $lock->release();
        }
        if ($final) {
            global $CFG;
            require_once($CFG->dirroot . '/mod/peercheck/lib.php');
            peercheck_update_grades($this->activity->record);
        }
        $this->complete($cohort);
    }

    /**
     * Votes on responses that are still visible.
     *
     * @return array[]
     */
    private function votes(): array {
        global $DB;
        $rows = $DB->get_recordset_sql(
            'SELECT c.id, c.reviewerid, c.submissionaid, c.submissionbid, c.winnerid
               FROM {peercheck_comparisons} c
               JOIN {peercheck_submissions} a ON a.id = c.submissionaid AND a.hidden = 0 AND a.submitted = 1
               JOIN {peercheck_submissions} b ON b.id = c.submissionbid AND b.hidden = 0 AND b.submitted = 1
              WHERE c.peercheckid = ? AND c.timedecided > 0
           ORDER BY c.id',
            [$this->activity->id]
        );
        $votes = [];
        foreach ($rows as $row) {
            $winner = (int) $row->winnerid;
            $votes[] = [
                'winner' => $winner,
                'loser' => (int) ($winner === (int) $row->submissionaid ? $row->submissionbid : $row->submissionaid),
                // Votes of people whose data was deleted do not belong together.
                'reviewer' => $row->reviewerid ? (int) $row->reviewerid : 'deleted' . $row->id,
            ];
        }
        $rows->close();
        return $votes;
    }

    /**
     * Writes the results into the responses, only where something has changed.
     *
     * @param cohort $cohort
     * @param array[] $votes
     * @param float[] $agreement By person
     * @param float[] $weights By person
     */
    private function store(cohort $cohort, array $votes, array $agreement, array $weights): void {
        global $DB;
        $count = array_count_values(array_merge(array_column($votes, 'winner'), array_column($votes, 'loser')));
        $wins = array_count_values(array_column($votes, 'winner'));
        $ratings = array_map([rating::class, 'to_rating'], rating::strengths($votes, $weights));
        $positions = [];
        foreach ($cohort->submissions as $id => $row) {
            $userid = (int) $row->userid;
            $key = $cohort->pool_key($userid);
            $positions[$key] ??= rating::percentiles(array_intersect_key($ratings, $cohort->peers($userid)));
            $new = [
                'elorating' => $ratings[$id] ?? rating::START,
                'percentile' => $positions[$key][$id] ?? null,
                'comparisoncount' => $count[$id] ?? 0,
                'wincount' => $wins[$id] ?? 0,
                'reviewerweight' => $weights[$userid] ?? 1,
                'agreement' => isset($agreement[$userid]) ? round(100 * $agreement[$userid], 2) : null,
            ];
            foreach ($new as $field => $value) {
                $old = $row->$field === null ? null : (float) $row->$field;
                if ($old !== ($value === null ? null : (float) $value)) {
                    $DB->update_record('peercheck_submissions', ['id' => $id] + $new);
                    break;
                }
            }
        }
    }

    /**
     * Completes the activity for learners who have enough pairs without another vote. That happens when a teacher asks for fewer
     * pairs, and in small cohorts once no more responses can arrive.
     *
     * @param cohort $cohort
     */
    private function complete(cohort $cohort): void {
        global $DB;
        if (!$this->activity->record->completionsubmitandreview) {
            return;
        }
        $select = 'coursemoduleid = ? AND completionstate > 0';
        $done = $DB->get_fieldset_select('course_modules_completion', 'userid', $select, [$this->activity->cm->id]);
        $done = array_fill_keys($done, true);
        $decided = $cohort->decided();
        foreach ($cohort->submissions as $row) {
            $finished = ($decided[$row->userid] ?? 0) >= $cohort->required($row);
            if ($finished && !$row->deleted && !isset($done[$row->userid])) {
                completion::update($this->activity, (int) $row->userid);
            }
        }
    }
}

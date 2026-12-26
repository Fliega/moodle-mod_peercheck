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
 * Sheet for revision: best responses, picks of the teacher and good reasons.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class studypack {
    /** @var int Reasons shown for each response */
    private const REASONS = 2;

    /** @var int Most picks of the teacher */
    private const PICKS = 20;

    /**
     * Study pack for one person.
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
     * Whether the person can open it. Learners can after the end, or after comparing if there is no end.
     *
     * @return bool
     */
    public function is_available(): bool {
        if (has_capability('mod/peercheck:viewreport', $this->activity->context, $this->userid)) {
            return true;
        }
        if ($this->activity->record->timeclose && !$this->activity->has_closed()) {
            return false;
        }
        return (new progress($this->activity, $this->userid))->state() === progress::INSIGHTS;
    }

    /**
     * Responses in the pack.
     *
     * @return array[] Keys submission, top, pick and reasons
     */
    public function entries(): array {
        $insights = new insights($this->activity, $this->userid);
        $pool = new pool($this->activity, $this->userid);
        $picks = $pool->responses('s.*', 's.isinstructorpick = 1', [], 's.elorating DESC, s.token', 0, self::PICKS);
        $entries = [];
        foreach ($insights->exemplars() + $picks as $id => $submission) {
            $entries[] = [
                'submission' => $submission,
                'top' => $insights->top_share($id),
                'pick' => (bool) $submission->isinstructorpick,
                'reasons' => $this->reasons($id),
            ];
        }
        return $entries;
    }

    /**
     * Longest reasons in favour of a response, from people whose votes count fully first.
     *
     * @param int $submissionid
     * @return string[]
     */
    private function reasons(int $submissionid): array {
        global $DB;
        $rows = $DB->get_records_sql(
            'SELECT c.id, c.rationale, c.starterchip, s.reviewerweight
               FROM {peercheck_comparisons} c
          LEFT JOIN {peercheck_submissions} s ON s.peercheckid = c.peercheckid AND s.userid = c.reviewerid
              WHERE c.winnerid = ? AND c.timedecided > 0
           ORDER BY c.id',
            [$submissionid],
            0,
            100
        );
        $order = fn(\stdClass $row): array => [(float) $row->reviewerweight, \core_text::strlen((string) $row->rationale)];
        usort($rows, fn(\stdClass $a, \stdClass $b): int => $order($b) <=> $order($a));
        $texts = array_filter(array_map([insights::class, 'reason_text'], $rows), fn(string $text): bool => $text !== '');
        return array_slice(array_values(array_unique($texts)), 0, self::REASONS);
    }
}

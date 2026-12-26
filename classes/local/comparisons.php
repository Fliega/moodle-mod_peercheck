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

use mod_peercheck\event\comparison_submitted;

/**
 * Draws pairs for a learner and stores the votes.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class comparisons {
    /** @var string[] Beginnings of a sentence for the mode for schools */
    public const CHIPS = ['evidence', 'clear', 'example', 'complete', 'explains', 'order'];

    /** @var int Shortest reason in the mode for universities, in characters */
    public const MIN_RATIONALE = 40;

    /** @var int How many of the least compared responses compete for the second place of a pair */
    private const CANDIDATES = 8;

    /**
     * Comparisons of one person.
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
     * Seconds a pair has to be open before a vote counts.
     *
     * @return int
     */
    public static function min_dwell(): int {
        $seconds = get_config('mod_peercheck', 'mindwell');
        return $seconds === false ? 15 : max(0, (int) $seconds);
    }

    /**
     * The open pair, or a new one.
     *
     * @return \stdClass|null Row of the comparison with the responses "a" and "b", null if there is no pair
     */
    public function current(): ?\stdClass {
        $lock = $this->activity->lock('user' . $this->userid);
        try {
            return $this->open_pair() ?? $this->draw();
        } finally {
            $lock->release();
        }
    }

    /**
     * The open pair. A pair with a response that is gone or hidden by now is thrown away.
     *
     * @return \stdClass|null
     */
    private function open_pair(): ?\stdClass {
        global $DB;
        $conditions = ['peercheckid' => $this->activity->id, 'reviewerid' => $this->userid, 'timedecided' => 0];
        foreach ($DB->get_records('peercheck_comparisons', $conditions, 'id') as $row) {
            $extra = 's.id IN (:ida, :idb)';
            $ids = ['ida' => $row->submissionaid, 'idb' => $row->submissionbid];
            $found = (new pool($this->activity, $this->userid))->responses('s.*', $extra, $ids);
            if (count($found) === 2) {
                $row->a = $found[$row->submissionaid];
                $row->b = $found[$row->submissionbid];
                return $row;
            }
            $DB->delete_records('peercheck_comparisons', ['id' => $row->id]);
        }
        return null;
    }

    /**
     * Draws a new pair and stores it, so that nobody can choose a pair or shorten the time for reading.
     *
     * @return \stdClass|null
     */
    private function draw(): ?\stdClass {
        global $DB;
        $conditions = ['peercheckid' => $this->activity->id, 'reviewerid' => $this->userid];
        $seen = $known = [];
        foreach ($DB->get_records('peercheck_comparisons', $conditions, 'id', 'id, submissionaid, submissionbid') as $row) {
            $known[self::key((int) $row->submissionaid, (int) $row->submissionbid)] = true;
            foreach ([$row->submissionaid, $row->submissionbid] as $id) {
                $seen[$id] = ($seen[$id] ?? 0) + 1;
            }
        }
        $pool = new pool($this->activity, $this->userid);
        $fields = 's.id, s.comparisoncount, s.elorating';
        $others = $pool->responses($fields, 's.userid <> :self', ['self' => $this->userid]);
        $pair = self::choose(array_values($others), $seen, $known);
        if (!$pair) {
            return null;
        }
        // The place on the screen is random, because the left side is chosen more often.
        shuffle($pair);
        $DB->insert_record('peercheck_comparisons', $conditions + [
            'submissionaid' => $pair[0],
            'submissionbid' => $pair[1],
            'timecreated' => activity::now(),
        ]);
        return $this->open_pair();
    }

    /**
     * Name of a pair, the same for both orders.
     *
     * @param int $one
     * @param int $two
     * @return string
     */
    private static function key(int $one, int $two): string {
        return min($one, $two) . '-' . max($one, $two);
    }

    /**
     * Chooses two responses: new to the person, compared least often so far, and close to each other.
     *
     * @param \stdClass[] $rows Responses with id, comparisoncount and elorating
     * @param int[] $seen How often the person has read a response, by its id
     * @param bool[] $known Pairs the person has decided
     * @return int[]|null Two ids
     */
    public static function choose(array $rows, array $seen, array $known): ?array {
        shuffle($rows);
        $order = fn(\stdClass $row): array => [$seen[$row->id] ?? 0, (int) $row->comparisoncount];
        usort($rows, fn(\stdClass $a, \stdClass $b): int => $order($a) <=> $order($b));
        foreach ($rows as $first => $one) {
            $candidates = [];
            foreach (array_slice($rows, $first + 1) as $two) {
                if (!isset($known[self::key((int) $one->id, (int) $two->id)])) {
                    $candidates[] = $two;
                }
                if (count($candidates) === self::CANDIDATES) {
                    break;
                }
            }
            if ($candidates) {
                $distance = fn(\stdClass $row): float => abs((float) $row->elorating - (float) $one->elorating);
                usort($candidates, fn(\stdClass $a, \stdClass $b): int => $distance($a) <=> $distance($b));
                return [(int) $one->id, (int) $candidates[0]->id];
            }
        }
        return null;
    }

    /**
     * Stores a vote.
     *
     * @param int $comparisonid
     * @param int $winnerid Response the person prefers
     * @param string $rationale
     * @param string $chip Beginning of the sentence, only in the mode for schools
     */
    public function decide(int $comparisonid, int $winnerid, string $rationale, string $chip): void {
        $rationale = text::limited($rationale, text::MAX_NOTE);
        $lock = $this->activity->lock('user' . $this->userid);
        try {
            if (!$this->activity->is_open()) {
                throw new \moodle_exception('error_closed', 'mod_peercheck');
            }
            $row = $this->open_pair();
            if (!$row || (int) $row->id !== $comparisonid) {
                throw new \moodle_exception('error_pairgone', 'mod_peercheck');
            }
            if (!in_array($winnerid, [(int) $row->submissionaid, (int) $row->submissionbid], true)) {
                throw new \moodle_exception('error_nochoice', 'mod_peercheck');
            }
            $dwell = activity::now() - (int) $row->timecreated;
            if ($dwell < self::min_dwell()) {
                throw new \moodle_exception('error_dwell', 'mod_peercheck', '', self::min_dwell() - $dwell);
            }
            $this->check_reason($rationale, $chip);
            $this->store($row, $winnerid, $rationale, $chip, $dwell);
        } finally {
            $lock->release();
        }
        if ((new progress($this->activity, $this->userid))->is_unlocked()) {
            completion::update($this->activity, $this->userid);
        }
        comparison_submitted::create([
            'objectid' => $comparisonid,
            'context' => $this->activity->context,
            'userid' => $this->userid,
        ])->trigger();
    }

    /**
     * Writes a vote and moves both ratings.
     *
     * @param \stdClass $row Row of the comparison
     * @param int $winnerid
     * @param string $rationale
     * @param string $chip
     * @param int $dwell
     */
    private function store(\stdClass $row, int $winnerid, string $rationale, string $chip, int $dwell): void {
        global $DB;
        $winner = $winnerid === (int) $row->submissionaid ? $row->a : $row->b;
        $loser = $winner === $row->a ? $row->b : $row->a;
        $own = ['peercheckid' => $this->activity->id, 'userid' => $this->userid];
        $weight = (float) $DB->get_field('peercheck_submissions', 'reviewerweight', $own, MUST_EXIST);
        $gain = rating::elo_gain((float) $winner->elorating, (float) $loser->elorating, $weight);

        $transaction = $DB->start_delegated_transaction();
        $DB->update_record('peercheck_comparisons', [
            'id' => $row->id,
            'winnerid' => $winnerid,
            'rationale' => $rationale,
            'starterchip' => $this->activity->is_k12() ? $chip : null,
            'dwellseconds' => $dwell,
            'timedecided' => activity::now(),
        ]);
        // Relative changes, so that votes that arrive together do not overwrite each other. Always in the order of the ids.
        $changes = [(int) $winner->id => [$gain, 1], (int) $loser->id => [-$gain, 0]];
        ksort($changes);
        foreach ($changes as $id => [$change, $won]) {
            $DB->execute(
                'UPDATE {peercheck_submissions}
                    SET elorating = elorating + ?, comparisoncount = comparisoncount + 1, wincount = wincount + ?
                  WHERE id = ?',
                [round($change, 2), $won, $id]
            );
        }
        $transaction->allow_commit();
    }

    /**
     * Refuses a missing reason, and one the person has used before.
     *
     * @param string $rationale
     * @param string $chip
     */
    private function check_reason(string $rationale, string $chip): void {
        global $DB;
        if ($this->activity->is_k12()) {
            if (!in_array($chip, self::CHIPS, true)) {
                throw new \moodle_exception('error_chip', 'mod_peercheck');
            }
            text::check_words($rationale);
            return;
        }
        $letters = preg_match_all('/[\p{L}\p{N}]/u', $rationale);
        if (\core_text::strlen($rationale) < self::MIN_RATIONALE || $letters < self::MIN_RATIONALE / 2) {
            throw new \moodle_exception('error_rationale', 'mod_peercheck', '', self::MIN_RATIONALE);
        }
        $limit = (float) (get_config('mod_peercheck', 'maxsimilarity') ?: 80);
        $select = 'peercheckid = ? AND reviewerid = ? AND timedecided > 0';
        $params = [$this->activity->id, $this->userid];
        foreach ($DB->get_records_select('peercheck_comparisons', $select, $params, 'id', 'id, rationale') as $earlier) {
            if (text::similarity($rationale, (string) $earlier->rationale) >= $limit) {
                throw new \moodle_exception('error_similar', 'mod_peercheck');
            }
        }
    }
}

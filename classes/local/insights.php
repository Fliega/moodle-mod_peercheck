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
 * What a person reads after comparing: own position, feedback and the responses of the cohort.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class insights {
    /** @var string[] Orders of the feed */
    public const SORTS = ['top', 'discussed', 'controversial'];

    /** @var int Responses on one page of the feed */
    public const PAGE = 12;

    /** @var int Responses shown in the mode for schools and in the study pack */
    public const EXEMPLARS = 5;

    /** @var int Fewer responses give no position, because it would mean nothing and could identify people */
    public const MIN_COHORT = 5;

    /** @var int Difference in points that still counts as a good self-assessment */
    private const TOLERANCE = 15;

    /** @var pool */
    private readonly pool $pool;

    /** @var bool Whether the person is a teacher */
    public readonly bool $staff;

    /** @var float[]|null Ratings of all compared responses of the pool, best first */
    private ?array $ratings = null;

    /**
     * Results for one person.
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
        $this->pool = new pool($activity, $userid);
        $this->staff = has_capability('mod/peercheck:viewreport', $activity->context, $userid);
    }

    /**
     * Ratings of the pool.
     *
     * @return float[] By response, best first
     */
    private function ratings(): array {
        if ($this->ratings === null) {
            $rows = $this->pool->responses('s.id, s.elorating', 's.comparisoncount > 0', [], 's.elorating DESC, s.token');
            $this->ratings = array_map(fn(\stdClass $row): float => (float) $row->elorating, $rows);
        }
        return $this->ratings;
    }

    /**
     * Whether positions are shown.
     *
     * @return bool
     */
    private function has_positions(): bool {
        return count($this->ratings()) >= self::MIN_COHORT;
    }

    /**
     * Share of the cohort a response belongs to, such as 5 for "Top 5%".
     *
     * @param int $submissionid
     * @return int|null Null without a position
     */
    public function top_share(int $submissionid): ?int {
        $ratings = $this->ratings();
        if (!isset($ratings[$submissionid]) || !$this->has_positions()) {
            return null;
        }
        $better = count(array_filter($ratings, fn(float $rating): bool => $rating > $ratings[$submissionid]));
        return (int) ceil(100 * ($better + 1) / count($ratings));
    }

    /**
     * Compares the confidence of a person with the position of the response.
     *
     * @param \stdClass $submission
     * @return array|null Keys confidence, percentile, top and verdict (well, over or under), null without a position
     */
    public function calibration(\stdClass $submission): ?array {
        $top = $this->top_share((int) $submission->id);
        if ($top === null || $submission->confidencepct === null) {
            return null;
        }
        $confidence = (int) $submission->confidencepct;
        $percentile = (int) round(rating::percentiles($this->ratings())[$submission->id]);
        $verdict = 'well';
        if (abs($confidence - $percentile) > self::TOLERANCE) {
            $verdict = $confidence > $percentile ? 'over' : 'under';
        }
        return ['confidence' => $confidence, 'percentile' => $percentile, 'top' => $top, 'verdict' => $verdict];
    }

    /**
     * Whether the person sees only the best responses.
     *
     * @return bool
     */
    public function is_restricted(): bool {
        return $this->activity->is_k12() && !$this->staff;
    }

    /**
     * Best responses of the cohort.
     *
     * @return \stdClass[]
     */
    public function exemplars(): array {
        return $this->pool->responses('s.*', 's.comparisoncount > 0', [], 's.elorating DESC, s.token', 0, self::EXEMPLARS);
    }

    /**
     * One page of the feed.
     *
     * @param string $sort One of SORTS
     * @param int $page From 0
     * @return array The responses and whether there are more
     */
    public function feed(string $sort, int $page): array {
        if ($this->is_restricted()) {
            return [$this->exemplars(), false];
        }
        [$extra, $order] = match ($sort) {
            'discussed' => ['s.discussioncount > 0', 's.discussioncount DESC, s.token'],
            'controversial' => [
                's.comparisoncount > 1 AND s.wincount > 0 AND s.wincount < s.comparisoncount',
                'ABS(2.0 * s.wincount - s.comparisoncount) / s.comparisoncount, s.comparisoncount DESC, s.token',
            ],
            default => ['1 = 1', 's.elorating DESC, s.token'],
        };
        $rows = $this->pool->responses('s.*', $extra, [], $order, max(0, $page) * self::PAGE, self::PAGE + 1);
        return [array_slice($rows, 0, self::PAGE, true), count($rows) > self::PAGE];
    }

    /**
     * Loads a response the person may read.
     *
     * @param int $submissionid
     * @return \stdClass
     */
    public function readable(int $submissionid): \stdClass {
        if ($this->staff) {
            // Teachers also read responses they have hidden.
            return (new moderation($this->activity, $this->userid))->find($submissionid);
        }
        (new progress($this->activity, $this->userid))->require_insights();
        $found = $this->pool->responses('s.*', 's.id = :id', ['id' => $submissionid]);
        $submission = reset($found);
        if ($submission && $this->is_restricted() && (int) $submission->userid !== $this->userid) {
            $submission = $this->exemplars()[$submissionid] ?? false;
        }
        if (!$submission) {
            throw new \moodle_exception('error_notfound', 'mod_peercheck');
        }
        return $submission;
    }

    /**
     * Reasons peers gave for or against a response. In the mode for schools only those in favour.
     *
     * @param \stdClass $submission
     * @param int $limit
     * @return array[] Keys text and won
     */
    public function reasons(\stdClass $submission, int $limit = 20): array {
        global $DB;
        $select = '(submissionaid = :a OR submissionbid = :b) AND timedecided > 0';
        $params = ['a' => $submission->id, 'b' => $submission->id];
        if ($this->activity->is_k12()) {
            $select .= ' AND winnerid = :winner';
            $params['winner'] = $submission->id;
        }
        $rows = $DB->get_records_select('peercheck_comparisons', $select, $params, 'id DESC', '*', 0, $limit);
        $reasons = [];
        foreach ($rows as $row) {
            $text = self::reason_text($row);
            if ($text !== '') {
                $reasons[] = ['text' => $text, 'won' => (int) $row->winnerid === (int) $submission->id];
            }
        }
        return $reasons;
    }

    /**
     * Reason of a vote as one text.
     *
     * @param \stdClass $row Row of the comparison
     * @return string Plain text, not escaped
     */
    public static function reason_text(\stdClass $row): string {
        $text = trim((string) $row->rationale);
        if (in_array($row->starterchip, comparisons::CHIPS, true)) {
            $text = trim(get_string('chip_' . $row->starterchip, 'mod_peercheck') . ' ' . $text);
        }
        return $text;
    }
}

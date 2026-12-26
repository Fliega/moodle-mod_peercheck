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
 * Where a learner is: writing, comparing or reading the results.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class progress {
    /** @var string The activity has not started */
    public const NOTOPEN = 'notopen';

    /** @var string The person has to start the timer first */
    public const START = 'start';

    /** @var string The person writes */
    public const DRAFTING = 'drafting';

    /** @var string The person compares */
    public const COMPARING = 'comparing';

    /** @var string Too few responses for another pair */
    public const WAITING = 'waiting';

    /** @var string The person reads the results */
    public const INSIGHTS = 'insights';

    /** @var string The grade is hidden, so the results are too */
    public const HELD = 'held';

    /** @var string It is over and the person did not finish */
    public const MISSED = 'missed';

    /** @var \stdClass|null Response of the person */
    public readonly ?\stdClass $submission;

    /** @var int Pairs the person has decided */
    public readonly int $decided;

    /** @var int|null */
    private ?int $required = null;

    /** @var pool */
    public readonly pool $pool;

    /**
     * Reads the progress of one person.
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
        global $DB;
        $conditions = ['peercheckid' => $activity->id, 'userid' => $userid];
        $this->submission = $DB->get_record('peercheck_submissions', $conditions) ?: null;
        $select = 'peercheckid = :peercheckid AND reviewerid = :userid AND timedecided > 0';
        $this->decided = $this->submission ? $DB->count_records_select('peercheck_comparisons', $select, $conditions) : 0;
        $this->pool = new pool($activity, $userid);
    }

    /**
     * Whether the response was handed in.
     *
     * @return bool
     */
    public function has_submitted(): bool {
        return $this->submission && $this->submission->submitted;
    }

    /**
     * Pairs the person has to decide. The number is lower in small cohorts, once no more responses can arrive.
     *
     * @return int
     */
    public function required(): int {
        if ($this->required === null) {
            $this->required = (int) $this->activity->record->requiredpairs;
            if (!$this->activity->accepts_responses()) {
                $others = $this->pool->count_others();
                $this->required = min($this->required, intdiv($others * ($others - 1), 2));
            }
        }
        return $this->required;
    }

    /**
     * Whether the person has done everything and may read the results.
     *
     * @return bool
     */
    public function is_unlocked(): bool {
        return $this->has_submitted() && $this->decided >= $this->required();
    }

    /**
     * Current state.
     *
     * @return string One of the constants
     */
    public function state(): string {
        if (!$this->activity->has_opened()) {
            return self::NOTOPEN;
        }
        if (!$this->has_submitted()) {
            if (!$this->activity->accepts_responses()) {
                return self::MISSED;
            }
            return !$this->submission && $this->activity->time_limit() ? self::START : self::DRAFTING;
        }
        if ($this->is_unlocked()) {
            return grades::are_hidden($this->activity, $this->userid) ? self::HELD : self::INSIGHTS;
        }
        if ($this->activity->has_closed()) {
            return self::MISSED;
        }
        return (new comparisons($this->activity, $this->userid))->current() ? self::COMPARING : self::WAITING;
    }

    /**
     * Whether the person may read the results. Unlike state() this never draws a pair.
     *
     * @return bool
     */
    public function has_insights(): bool {
        return $this->activity->has_opened() && $this->is_unlocked() && !grades::are_hidden($this->activity, $this->userid);
    }

    /**
     * Stops unless the person may read the results.
     */
    public function require_insights(): void {
        if (!$this->has_insights()) {
            throw new \moodle_exception('error_locked', 'mod_peercheck');
        }
    }
}

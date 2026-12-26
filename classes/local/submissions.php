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

use mod_peercheck\event\response_submitted;

/**
 * Writing, handing in and revising a response.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submissions {
    /** @var int Seconds a request may take after a time limit has ended */
    private const GRACE = 15;

    /**
     * Responses of one person.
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
     * Row of the person.
     *
     * @return \stdClass|null
     */
    private function row(): ?\stdClass {
        global $DB;
        $conditions = ['peercheckid' => $this->activity->id, 'userid' => $this->userid];
        return $DB->get_record('peercheck_submissions', $conditions) ?: null;
    }

    /**
     * Starts a response. The time limit counts from here.
     *
     * @return \stdClass Row of the response
     */
    public function start(): \stdClass {
        $lock = $this->activity->lock('user' . $this->userid);
        try {
            return $this->row() ?? $this->create();
        } finally {
            $lock->release();
        }
    }

    /**
     * Adds an empty response.
     *
     * @return \stdClass Row of the response
     */
    private function create(): \stdClass {
        global $DB;
        $this->require_open();
        $now = activity::now();
        $row = [
            'peercheckid' => $this->activity->id,
            'userid' => $this->userid,
            'contentformat' => FORMAT_MARKDOWN,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        for ($try = 1; $try <= 3; $try++) {
            try {
                $names = [
                    'aliasname' => alias::create($this->activity->id),
                    'token' => alias::token($this->activity->id),
                ];
                $id = $DB->insert_record('peercheck_submissions', $row + $names);
                return $DB->get_record('peercheck_submissions', ['id' => $id], '*', MUST_EXIST);
            } catch (\dml_write_exception $e) {
                // Somebody else took the same pseudonym or number at this moment.
                if ($try === 3) {
                    throw $e;
                }
            }
        }
        throw new \coding_exception('Not reached');
    }

    /**
     * Stops unless responses are accepted.
     */
    private function require_open(): void {
        if (!$this->activity->accepts_responses()) {
            throw new \moodle_exception('error_closed', 'mod_peercheck');
        }
    }

    /**
     * Saves a draft.
     *
     * @param \stdClass $data Fields headline, content, confidencepct, draftseconds and pasteflags
     */
    public function save_draft(\stdClass $data): void {
        $this->write($data, false);
    }

    /**
     * Hands in the response. It cannot be changed afterwards.
     *
     * @param \stdClass $data See save_draft()
     */
    public function submit(\stdClass $data): void {
        $row = $this->write($data, true);
        response_submitted::create([
            'objectid' => $row->id,
            'context' => $this->activity->context,
            'userid' => $this->userid,
        ])->trigger();
    }

    /**
     * Stores a response.
     *
     * @param \stdClass $data See save_draft()
     * @param bool $final Whether it is handed in
     * @return \stdClass Row of the response
     */
    private function write(\stdClass $data, bool $final): \stdClass {
        global $DB;
        $headline = text::line($data->headline, text::MAX_HEADLINE);
        $content = text::limited($data->content, text::MAX_CONTENT);
        $confidence = $data->confidencepct === null ? null : max(0, min(100, (int) $data->confidencepct));
        if ($final) {
            $this->check($headline, $content, $confidence);
        }
        $this->start();
        $lock = $this->activity->lock('user' . $this->userid);
        try {
            $this->require_open();
            $row = $this->row();
            if ($row->submitted) {
                throw new \moodle_exception('error_submitted', 'mod_peercheck');
            }
            $now = activity::now();
            $elapsed = max(0, $now - (int) $row->timecreated);
            $row->headline = $headline;
            $row->content = $content;
            $row->confidencepct = $this->activity->is_k12() ? null : $confidence;
            // The browser measures both values, so they are kept within what is possible.
            $row->draftseconds = max((int) $row->draftseconds, min((int) $data->draftseconds, $elapsed));
            $row->pasteflags = max((int) $row->pasteflags, min((int) $data->pasteflags, 9999));
            $row->timemodified = $now;
            if ($final) {
                $limit = $this->activity->time_limit();
                $row->submitted = 1;
                $row->timesubmitted = $now;
                $row->overtime = (int) ($limit && $elapsed > $limit + self::GRACE);
            }
            $DB->update_record('peercheck_submissions', $row);
            return $row;
        } finally {
            $lock->release();
        }
    }

    /**
     * Refuses an incomplete response.
     *
     * @param string $headline
     * @param string $content
     * @param int|null $confidence
     */
    private function check(string $headline, string $content, ?int $confidence): void {
        if ($headline === '') {
            throw new \moodle_exception('error_headline', 'mod_peercheck');
        }
        $this->check_words($content);
        if ($this->activity->is_k12()) {
            text::check_words($headline, $content);
        } else if ($confidence === null) {
            throw new \moodle_exception('error_confidence', 'mod_peercheck');
        }
    }

    /**
     * Refuses a response that is empty, too short or too long.
     *
     * @param string $content
     */
    private function check_words(string $content): void {
        $words = text::words($content);
        $min = max(1, (int) $this->activity->record->minwords);
        $max = (int) $this->activity->record->maxwords;
        if ($words < $min) {
            throw new \moodle_exception('error_minwords', 'mod_peercheck', '', ['min' => $min, 'words' => $words]);
        }
        if ($max && $words > $max) {
            throw new \moodle_exception('error_maxwordscount', 'mod_peercheck', '', ['max' => $max, 'words' => $words]);
        }
    }

    /**
     * Seconds left for the revision.
     *
     * @param \stdClass $row Row of the response
     * @param activity $activity
     * @return int|null Null before the start
     */
    public static function revision_left(\stdClass $row, activity $activity): ?int {
        if (!$row->timerevisionstarted) {
            return null;
        }
        return max(0, (int) $row->timerevisionstarted + $activity->revision_time() - activity::now());
    }

    /**
     * Starts the time for the revision.
     */
    public function start_revision(): void {
        global $DB;
        if (!$this->activity->revision_time() || $this->activity->has_closed()) {
            throw new \moodle_exception('error_norevision', 'mod_peercheck');
        }
        $lock = $this->activity->lock('user' . $this->userid);
        try {
            $row = $this->row();
            if ($row && !$row->timerevisionstarted) {
                $DB->update_record('peercheck_submissions', ['id' => $row->id, 'timerevisionstarted' => activity::now()]);
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Stores the revision. The text that was compared stays as it is.
     *
     * @param string $content
     */
    public function save_revision(string $content): void {
        global $DB;
        $content = text::limited($content, text::MAX_CONTENT);
        $this->check_words($content);
        text::check_words($content);
        $row = $this->row();
        $end = $row ? (int) $row->timerevisionstarted + $this->activity->revision_time() + self::GRACE : 0;
        if (!$row || !$row->timerevisionstarted || !$this->activity->revision_time() || $end < activity::now()) {
            throw new \moodle_exception('error_norevision', 'mod_peercheck');
        }
        $update = ['id' => $row->id, 'revisedcontent' => $content, 'timerevised' => activity::now()];
        $DB->update_record('peercheck_submissions', $update);
    }
}

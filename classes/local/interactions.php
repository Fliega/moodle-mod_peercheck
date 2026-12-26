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
 * Upvotes, questions to the author, replies and flags.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class interactions {
    /** @var string */
    public const UPVOTE = 'upvote';

    /** @var string Question of a peer */
    public const QUESTION = 'defense_prompt';

    /** @var string Reply of the author */
    public const REPLY = 'defense_reply';

    /** @var string Report to the teacher */
    public const FLAG = 'flag';

    /** @var int Longest question, reply or report in characters */
    public const MAX_LENGTH = 300;

    /** @var int Questions one person can ask about one response */
    private const MAX_QUESTIONS = 3;

    /**
     * Interactions of one person.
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
     * Stops after the end of the activity.
     */
    private function require_open(): void {
        if (!$this->activity->is_open()) {
            throw new \moodle_exception('error_closed', 'mod_peercheck');
        }
    }

    /**
     * Adds a row.
     *
     * @param int $submissionid
     * @param string $type
     * @param string|null $content
     * @param int $parentid
     */
    private function add(int $submissionid, string $type, ?string $content = null, int $parentid = 0): void {
        global $DB;
        $DB->insert_record('peercheck_interactions', [
            'submissionid' => $submissionid,
            'userid' => $this->userid,
            'parentid' => $parentid,
            'type' => $type,
            'content' => $content,
            'timecreated' => activity::now(),
        ]);
    }

    /**
     * Counts upvotes, questions and replies of a response again.
     *
     * @param int $submissionid
     * @return int Upvotes
     */
    public static function count(int $submissionid): int {
        global $DB;
        $votes = $DB->count_records('peercheck_interactions', ['submissionid' => $submissionid, 'type' => self::UPVOTE]);
        $select = 'submissionid = ? AND type IN (?, ?)';
        $texts = $DB->count_records_select('peercheck_interactions', $select, [$submissionid, self::QUESTION, self::REPLY]);
        $DB->update_record('peercheck_submissions', [
            'id' => $submissionid,
            'upvotecount' => $votes,
            'discussioncount' => $texts,
        ]);
        return $votes;
    }

    /**
     * Gives an upvote or takes it back.
     *
     * @param int $submissionid
     * @return array Whether it is given now, and the number of upvotes
     */
    public function toggle_upvote(int $submissionid): array {
        global $DB;
        $this->require_open();
        $submission = (new insights($this->activity, $this->userid))->readable($submissionid);
        if ((int) $submission->userid === $this->userid) {
            throw new \moodle_exception('error_ownresponse', 'mod_peercheck');
        }
        $lock = $this->activity->lock('user' . $this->userid);
        try {
            $conditions = ['submissionid' => $submissionid, 'userid' => $this->userid, 'type' => self::UPVOTE];
            $given = !$DB->record_exists('peercheck_interactions', $conditions);
            if ($given) {
                $this->add($submissionid, self::UPVOTE);
            } else {
                $DB->delete_records('peercheck_interactions', $conditions);
            }
            return [$given, self::count($submissionid)];
        } finally {
            $lock->release();
        }
    }

    /**
     * Adds a question to the author, or the reply of the author.
     *
     * @param int $submissionid
     * @param int $parentid Question the author replies to, 0 for a new question
     * @param string $content
     */
    public function write(int $submissionid, int $parentid, string $content): void {
        $this->require_open();
        if ($this->activity->is_k12()) {
            throw new \moodle_exception('error_nodiscussion', 'mod_peercheck');
        }
        $submission = (new insights($this->activity, $this->userid))->readable($submissionid);
        $content = text::line($content, self::MAX_LENGTH);
        if ($content === '') {
            throw new \moodle_exception('error_empty', 'mod_peercheck');
        }
        $author = (int) $submission->userid === $this->userid;
        $lock = $this->activity->lock('user' . $this->userid);
        try {
            if (!$this->is_allowed($submissionid, $parentid, $author)) {
                throw new \moodle_exception('error_nodiscussion', 'mod_peercheck');
            }
            $this->add($submissionid, $author ? self::REPLY : self::QUESTION, $content, $parentid);
            self::count($submissionid);
        } finally {
            $lock->release();
        }
    }

    /**
     * The author replies once to each question, others only ask.
     *
     * @param int $submissionid
     * @param int $parentid
     * @param bool $author Whether the person wrote the response
     * @return bool
     */
    private function is_allowed(int $submissionid, int $parentid, bool $author): bool {
        global $DB;
        $conditions = ['submissionid' => $submissionid];
        if (!$author) {
            $own = $conditions + ['userid' => $this->userid, 'type' => self::QUESTION];
            return !$parentid && $DB->count_records('peercheck_interactions', $own) < self::MAX_QUESTIONS;
        }
        return $DB->record_exists('peercheck_interactions', $conditions + ['id' => $parentid, 'type' => self::QUESTION])
            && !$DB->record_exists('peercheck_interactions', $conditions + ['parentid' => $parentid, 'type' => self::REPLY]);
    }

    /**
     * Tells the teacher that a response is not acceptable. Possible for responses of the open pair too.
     *
     * @param int $submissionid
     * @param string $reason
     */
    public function flag(int $submissionid, string $reason): void {
        global $DB;
        $this->require_open();
        $reason = text::line($reason, self::MAX_LENGTH);
        $lock = $this->activity->lock('user' . $this->userid);
        try {
            $select = 'peercheckid = ? AND reviewerid = ? AND timedecided = 0 AND (submissionaid = ? OR submissionbid = ?)';
            $params = [$this->activity->id, $this->userid, $submissionid, $submissionid];
            if (!$DB->record_exists_select('peercheck_comparisons', $select, $params)) {
                (new insights($this->activity, $this->userid))->readable($submissionid);
            }
            $conditions = ['submissionid' => $submissionid, 'userid' => $this->userid, 'type' => self::FLAG];
            if (!$DB->record_exists('peercheck_interactions', $conditions)) {
                $this->add($submissionid, self::FLAG, $reason);
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Questions about a response with their replies.
     *
     * @param int $submissionid
     * @return \stdClass[] Questions with the additional field reply (row or null)
     */
    public static function questions(int $submissionid): array {
        global $DB;
        $select = 'submissionid = ? AND type IN (?, ?)';
        $params = [$submissionid, self::QUESTION, self::REPLY];
        $rows = $DB->get_records_select('peercheck_interactions', $select, $params, 'id', '*', 0, 400);
        $questions = array_filter($rows, fn(\stdClass $row): bool => $row->type === self::QUESTION);
        foreach ($questions as $question) {
            $question->reply = null;
        }
        foreach ($rows as $row) {
            if ($row->type === self::REPLY && isset($questions[$row->parentid])) {
                $questions[$row->parentid]->reply = $row;
            }
        }
        return $questions;
    }
}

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

use mod_peercheck\event\response_moderated;

/**
 * What teachers do with responses: pick, hide, answer flags and delete questions.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class moderation {
    /** @var array[] Changed column and its value by action */
    private const ACTIONS = [
        'pick' => ['isinstructorpick', 1],
        'unpick' => ['isinstructorpick', 0],
        'hide' => ['hidden', 1],
        'show' => ['hidden', 0],
    ];

    /**
     * Moderation by one teacher.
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
     * Loads a response of the groups of the teacher, also a hidden one.
     *
     * @param int $submissionid
     * @return \stdClass
     */
    public function find(int $submissionid): \stdClass {
        global $DB;
        [$sql, $params] = (new pool($this->activity, $this->userid))->sql('s.userid');
        $submission = $DB->get_record_sql(
            "SELECT s.*
               FROM {peercheck_submissions} s
              WHERE s.id = :id AND s.peercheckid = :peercheckid AND s.submitted = 1 AND $sql",
            ['id' => $submissionid, 'peercheckid' => $this->activity->id] + $params
        );
        if (!$submission) {
            throw new \moodle_exception('error_notfound', 'mod_peercheck');
        }
        return $submission;
    }

    /**
     * Changes a response.
     *
     * @param int $submissionid
     * @param string $action pick, unpick, hide, show or clearflags
     */
    public function act(int $submissionid, string $action): void {
        global $DB;
        $submission = $this->find($submissionid);
        if ($action === 'clearflags') {
            $conditions = ['submissionid' => $submission->id, 'type' => interactions::FLAG];
            $DB->delete_records('peercheck_interactions', $conditions);
        } else {
            [$field, $value] = self::ACTIONS[$action] ?? throw new \invalid_parameter_exception('Unknown action');
            $DB->update_record('peercheck_submissions', ['id' => $submission->id, $field => $value]);
            if ($field === 'hidden') {
                // Votes on hidden responses do not count, so all results change. If this fails, the task does it.
                $DB->set_field('peercheck', 'timecalculated', 0, ['id' => $this->activity->id]);
                (new recalculation($this->activity))->run();
            }
        }
        response_moderated::create([
            'objectid' => $submission->id,
            'context' => $this->activity->context,
            'userid' => $this->userid,
            'relateduserid' => $submission->userid,
            'other' => ['action' => $action],
        ])->trigger();
    }

    /**
     * Deletes a question with its reply, or a reply.
     *
     * @param int $interactionid
     */
    public function delete_message(int $interactionid): void {
        global $DB;
        $select = 'id = ? AND type IN (?, ?)';
        $params = [$interactionid, interactions::QUESTION, interactions::REPLY];
        $row = $DB->get_record_select('peercheck_interactions', $select, $params);
        if (!$row) {
            throw new \moodle_exception('error_notfound', 'mod_peercheck');
        }
        $submission = $this->find((int) $row->submissionid);
        $select = 'submissionid = ? AND (id = ? OR parentid = ?)';
        $DB->delete_records_select('peercheck_interactions', $select, [$submission->id, $row->id, $row->id]);
        interactions::count((int) $submission->id);
    }
}

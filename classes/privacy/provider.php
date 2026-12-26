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

namespace mod_peercheck\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_peercheck\local\activity;
use mod_peercheck\local\insights;
use mod_peercheck\local\interactions;
use mod_peercheck\local\progress;

/**
 * Personal data: responses, votes, and what people write about responses.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Data that is stored.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $tables = [
            'peercheck_submissions' => [
                'userid', 'aliasname', 'headline', 'content', 'confidencepct', 'draftseconds', 'pasteflags', 'overtime',
                'elorating',
                'percentile', 'reviewerweight', 'agreement', 'revisedcontent', 'timecreated', 'timesubmitted',
            ],
            'peercheck_comparisons' => ['reviewerid', 'winnerid', 'rationale', 'starterchip', 'dwellseconds', 'timedecided'],
            'peercheck_interactions' => ['userid', 'type', 'content', 'timecreated'],
        ];
        foreach ($tables as $table => $fields) {
            $texts = [];
            foreach ($fields as $field) {
                $texts[$field] = 'privacy:metadata:' . $table . ':' . $field;
            }
            $collection->add_database_table($table, $texts, 'privacy:metadata:' . $table);
        }
        $collection->add_subsystem_link('core_grades', [], 'privacy:metadata:core_grades');
        return $collection;
    }

    /**
     * Contexts with data of a person.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $from = "SELECT ctx.id
                   FROM {context} ctx
                   JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
                   JOIN {modules} m ON m.id = cm.module AND m.name = 'peercheck'";
        $params = ['level' => CONTEXT_MODULE, 'userid' => $userid];
        $list->add_from_sql(
            "$from JOIN {peercheck_submissions} s ON s.peercheckid = cm.instance WHERE s.userid = :userid",
            $params
        );
        $list->add_from_sql(
            "$from JOIN {peercheck_comparisons} c ON c.peercheckid = cm.instance WHERE c.reviewerid = :userid",
            $params
        );
        $list->add_from_sql(
            "$from JOIN {peercheck_submissions} s ON s.peercheckid = cm.instance
                   JOIN {peercheck_interactions} i ON i.submissionid = s.id WHERE i.userid = :userid",
            $params
        );
        return $list;
    }

    /**
     * People with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $id = self::instance($userlist->get_context());
        if (!$id) {
            return;
        }
        $params = ['id' => $id];
        $userlist->add_from_sql('userid', 'SELECT userid FROM {peercheck_submissions} WHERE peercheckid = :id', $params);
        $sql = 'SELECT reviewerid FROM {peercheck_comparisons} WHERE peercheckid = :id AND reviewerid > 0';
        $userlist->add_from_sql('reviewerid', $sql, $params);
        $sql = 'SELECT i.userid FROM {peercheck_interactions} i
                  JOIN {peercheck_submissions} s ON s.id = i.submissionid WHERE s.peercheckid = :id';
        $userlist->add_from_sql('userid', $sql, $params);
    }

    /**
     * Activity of a context.
     *
     * @param \context $context
     * @return int 0 if it is another context
     */
    private static function instance(\context $context): int {
        $cm = $context instanceof \context_module ? get_coursemodule_from_id('peercheck', $context->instanceid) : false;
        return $cm ? (int) $cm->instance : 0;
    }

    /**
     * Exports the data of a person.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        $user = $contextlist->get_user();
        foreach ($contextlist->get_contexts() as $context) {
            if (!self::instance($context)) {
                continue;
            }
            $activity = activity::from_cmid((int) $context->instanceid);
            $data = helper::get_context_data($context, $user);
            $data->response = self::export_response($activity, (int) $user->id);
            $data->comparisons = self::export_comparisons($activity, (int) $user->id);
            $data->interactions = self::export_interactions($activity, (int) $user->id);
            writer::with_context($context)->export_data([], $data);
            helper::export_context_files($context, $user);
        }
    }

    /**
     * Response of a person. The position is left out as long as the page does not show it.
     *
     * @param activity $activity
     * @param int $userid
     * @return \stdClass|null
     */
    private static function export_response(activity $activity, int $userid): ?\stdClass {
        global $DB;
        $row = $DB->get_record('peercheck_submissions', ['peercheckid' => $activity->id, 'userid' => $userid]);
        if (!$row) {
            return null;
        }
        $data = (object) [
            'pseudonym' => $row->aliasname,
            'headline' => $row->headline,
            'content' => $row->content,
            'revisedcontent' => $row->revisedcontent,
            'confidence' => $row->confidencepct,
            'draftseconds' => $row->draftseconds,
            'largepastes' => $row->pasteflags,
            'overtime' => transform::yesno($row->overtime),
            'timecreated' => transform::datetime($row->timecreated),
            'timesubmitted' => $row->timesubmitted ? transform::datetime($row->timesubmitted) : null,
        ];
        if ((new progress($activity, $userid))->state() === progress::INSIGHTS) {
            $data->agreement = $row->agreement;
            $data->reviewerweight = $row->reviewerweight;
            $data->reasons = array_column((new insights($activity, $userid))->reasons($row, 1000), 'text');
            if (!$activity->is_k12()) {
                $data->rating = $row->elorating;
                $data->percentile = $row->percentile;
            }
        }
        return $data;
    }

    /**
     * Votes of a person.
     *
     * @param activity $activity
     * @param int $userid
     * @return array[]
     */
    private static function export_comparisons(activity $activity, int $userid): array {
        global $DB;
        $rows = $DB->get_records_sql(
            'SELECT c.*, s.aliasname
               FROM {peercheck_comparisons} c
          LEFT JOIN {peercheck_submissions} s ON s.id = c.winnerid
              WHERE c.peercheckid = ? AND c.reviewerid = ? AND c.timedecided > 0
           ORDER BY c.id',
            [$activity->id, $userid]
        );
        return array_values(array_map(fn(\stdClass $row): array => [
            'preferred' => $row->aliasname,
            'reason' => insights::reason_text($row),
            'seconds' => $row->dwellseconds,
            'time' => transform::datetime($row->timedecided),
        ], $rows));
    }

    /**
     * Upvotes, questions, replies and reports of a person.
     *
     * @param activity $activity
     * @param int $userid
     * @return array[]
     */
    private static function export_interactions(activity $activity, int $userid): array {
        global $DB;
        $rows = $DB->get_records_sql(
            'SELECT i.*, s.aliasname
               FROM {peercheck_interactions} i
               JOIN {peercheck_submissions} s ON s.id = i.submissionid
              WHERE s.peercheckid = ? AND i.userid = ?
           ORDER BY i.id',
            [$activity->id, $userid]
        );
        return array_values(array_map(fn(\stdClass $row): array => [
            'type' => $row->type,
            'response' => $row->aliasname,
            'text' => $row->content,
            'time' => transform::datetime($row->timecreated),
        ], $rows));
    }

    /**
     * Deletes the data of everybody in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        $id = self::instance($context);
        if ($id) {
            activity::delete_user_data($id);
        }
    }

    /**
     * Deletes the data of one person.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            $id = self::instance($context);
            if ($id) {
                self::erase($id, (int) $contextlist->get_user()->id);
            }
        }
    }

    /**
     * Deletes the data of several people.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $id = self::instance($userlist->get_context());
        foreach ($id ? $userlist->get_userids() : [] as $userid) {
            self::erase($id, (int) $userid);
        }
    }

    /**
     * Deletes the data of one person. Votes stay without name and reason, because grades of others depend on them.
     *
     * @param int $id Activity
     * @param int $userid
     */
    private static function erase(int $id, int $userid): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $own = (int) $DB->get_field('peercheck_submissions', 'id', ['peercheckid' => $id, 'userid' => $userid]);
        if ($own) {
            $DB->delete_records('peercheck_interactions', ['submissionid' => $own]);
            $select = 'peercheckid = ? AND timedecided = 0 AND (submissionaid = ? OR submissionbid = ?)';
            $DB->delete_records_select('peercheck_comparisons', $select, [$id, $own, $own]);
            foreach (['submissionaid', 'submissionbid', 'winnerid'] as $field) {
                $DB->set_field('peercheck_comparisons', $field, 0, ['peercheckid' => $id, $field => $own]);
            }
            $DB->delete_records('peercheck_submissions', ['id' => $own]);
        }
        $votes = ['peercheckid' => $id, 'reviewerid' => $userid];
        $DB->delete_records('peercheck_comparisons', $votes + ['timedecided' => 0]);
        foreach (['rationale' => '', 'starterchip' => null, 'dwellseconds' => 0, 'reviewerid' => 0] as $field => $value) {
            $DB->set_field('peercheck_comparisons', $field, $value, $votes);
        }

        $select = 'userid = ? AND submissionid IN (SELECT id FROM {peercheck_submissions} WHERE peercheckid = ?)';
        $rows = $DB->get_records_select('peercheck_interactions', $select, [$userid, $id], '', 'id, submissionid, type');
        foreach ($rows as $row) {
            if ($row->type === interactions::QUESTION) {
                $DB->delete_records('peercheck_interactions', ['parentid' => $row->id]);
            }
            $DB->delete_records('peercheck_interactions', ['id' => $row->id]);
        }
        foreach (array_unique(array_column($rows, 'submissionid')) as $submissionid) {
            interactions::count((int) $submissionid);
        }
        $transaction->allow_commit();
    }
}

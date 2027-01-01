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
 * All responses of an activity and who is compared with whom, read at once for calculations.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cohort {
    /** @var \stdClass[] Responses that were handed in, by id */
    public readonly array $submissions;

    /** @var int[][]|null Groups by person, null if groups do not matter */
    private ?array $groups = null;

    /** @var int[][] Visible responses by group, 0 for everybody */
    private array $visible = [0 => []];

    /** @var bool[] People who see all groups */
    private array $everywhere = [];

    /**
     * Reads the responses and the groups.
     *
     * @param activity $activity
     */
    public function __construct(
        /** @var activity */
        private readonly activity $activity
    ) {
        global $DB;
        $this->submissions = $DB->get_records_sql(
            'SELECT s.id, s.userid, s.hidden, s.elorating, s.percentile, s.comparisoncount, s.wincount, s.reviewerweight,
                    s.agreement, u.deleted
               FROM {peercheck_submissions} s
               JOIN {user} u ON u.id = s.userid
              WHERE s.peercheckid = ? AND s.submitted = 1
           ORDER BY s.id',
            [$activity->id]
        );
        if ((int) groups_get_activity_groupmode($activity->cm) === SEPARATEGROUPS) {
            $this->read_groups($activity);
        }
        foreach ($this->submissions as $id => $submission) {
            if (!$submission->hidden) {
                foreach (array_merge([0], $this->groups[$submission->userid] ?? []) as $group) {
                    $this->visible[$group][$id] = (int) $id;
                }
            }
        }
    }

    /**
     * Reads who is in which group. The rules are those of the class pool.
     *
     * @param activity $activity
     */
    private function read_groups(activity $activity): void {
        global $DB;
        $this->groups = [];
        $params = ['courseid' => $activity->record->course];
        $grouping = '';
        if ($activity->cm->groupingid) {
            $grouping = 'AND g.id IN (SELECT gg.groupid FROM {groupings_groups} gg WHERE gg.groupingid = :groupingid)';
            $params['groupingid'] = $activity->cm->groupingid;
        }
        $rows = $DB->get_recordset_sql(
            "SELECT gm.id, gm.userid, gm.groupid
               FROM {groups_members} gm
               JOIN {groups} g ON g.id = gm.groupid
              WHERE g.courseid = :courseid AND g.participation = 1 $grouping",
            $params
        );
        foreach ($rows as $row) {
            $this->groups[$row->userid][] = (int) $row->groupid;
        }
        $rows->close();
        $all = get_users_by_capability($activity->context, 'moodle/site:accessallgroups', 'u.id');
        $this->everywhere = array_fill_keys(array_keys($all), true);
    }

    /**
     * Visible responses in the pool of a person, the own one included.
     *
     * @param int $userid
     * @return int[] Ids
     */
    public function peers(int $userid): array {
        if ($this->groups === null || isset($this->everywhere[$userid])) {
            return $this->visible[0];
        }
        $peers = [];
        foreach ($this->groups[$userid] ?? [] as $group) {
            $peers += $this->visible[$group] ?? [];
        }
        return $peers;
    }

    /**
     * Pairs each person has decided.
     *
     * @return int[] By user id
     */
    public function decided(): array {
        global $DB;
        $select = 'peercheckid = ? AND timedecided > 0 GROUP BY reviewerid';
        $params = [$this->activity->id];
        return $DB->get_records_select_menu('peercheck_comparisons', $select, $params, '', 'reviewerid, COUNT(1)');
    }

    /**
     * Pairs the author of a response has to decide. Fewer in small cohorts, once no more responses can arrive.
     *
     * @param \stdClass $submission One of the responses above
     * @return int
     */
    public function required(\stdClass $submission): int {
        $required = (int) $this->activity->record->requiredpairs;
        if ($this->activity->accepts_responses()) {
            return $required;
        }
        $others = count(array_diff_key($this->peers((int) $submission->userid), [$submission->id => true]));
        return min($required, intdiv($others * ($others - 1), 2));
    }

    /**
     * Name of the pool of a person. People with the same name have the same peers.
     *
     * @param int $userid
     * @return string
     */
    public function pool_key(int $userid): string {
        if ($this->groups === null || isset($this->everywhere[$userid])) {
            return 'all';
        }
        $groups = $this->groups[$userid] ?? [];
        sort($groups);
        return implode(',', $groups);
    }
}

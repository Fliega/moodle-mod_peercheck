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
 * Whose responses a person works with. The only place that knows about groups.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pool {
    /** @var int[]|null|false Groups, null for everybody, false before the first use */
    private array|null|false $groups = false;

    /**
     * Pool of one person.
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
     * Groups whose members belong to the pool.
     *
     * @return int[]|null Null for everybody, empty for nobody
     */
    public function groups(): ?array {
        if ($this->groups === false) {
            $cm = $this->activity->cm;
            $this->groups = null;
            $separate = (int) groups_get_activity_groupmode($cm) === SEPARATEGROUPS;
            if ($separate && !has_capability('moodle/site:accessallgroups', $this->activity->context, $this->userid)) {
                $groups = groups_get_all_groups($cm->course, $this->userid, $cm->groupingid, 'g.id', false, true);
                $this->groups = array_map('intval', array_keys($groups ?: []));
            }
        }
        return $this->groups;
    }

    /**
     * Condition for people of the pool.
     *
     * @param string $field Column with the user id
     * @param int $group Only this group, 0 for all groups of the pool
     * @return array SQL and named parameters
     */
    public function sql(string $field, int $group = 0): array {
        global $DB;
        $groups = $this->groups();
        if ($group) {
            $groups = $groups === null || in_array($group, $groups, true) ? [$group] : [];
        }
        if ($groups === null) {
            return ['1 = 1', []];
        }
        if (!$groups) {
            return ['1 = 0', []];
        }
        [$in, $params] = $DB->get_in_or_equal($groups, SQL_PARAMS_NAMED, 'pool');
        return ["$field IN (SELECT gm.userid FROM {groups_members} gm WHERE gm.groupid $in)", $params];
    }

    /**
     * Responses of the pool that can be compared and read.
     *
     * @param string $fields
     * @param string $extra Further condition
     * @param array $params Its named parameters
     * @param string $sort
     * @param int $from
     * @param int $limit
     * @return \stdClass[]
     */
    public function responses(
        string $fields = 's.*',
        string $extra = '1 = 1',
        array $params = [],
        string $sort = 's.id',
        int $from = 0,
        int $limit = 0
    ): array {
        global $DB;
        [$sql, $poolparams] = $this->sql('s.userid');
        return $DB->get_records_sql(
            "SELECT $fields
               FROM {peercheck_submissions} s
              WHERE s.peercheckid = :peercheckid AND s.submitted = 1 AND s.hidden = 0 AND $sql AND $extra
           ORDER BY $sort",
            ['peercheckid' => $this->activity->id] + $poolparams + $params,
            $from,
            $limit
        );
    }

    /**
     * Number of responses of other people in the pool.
     *
     * @return int
     */
    public function count_others(): int {
        global $DB;
        [$sql, $params] = $this->sql('s.userid');
        return $DB->count_records_sql(
            "SELECT COUNT(1)
               FROM {peercheck_submissions} s
              WHERE s.peercheckid = :peercheckid AND s.submitted = 1 AND s.hidden = 0 AND s.userid <> :self AND $sql",
            ['peercheckid' => $this->activity->id, 'self' => $this->userid] + $params
        );
    }
}

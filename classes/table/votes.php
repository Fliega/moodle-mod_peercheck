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

namespace mod_peercheck\table;

use mod_peercheck\local\activity;
use mod_peercheck\local\insights;
use mod_peercheck\local\pool;

/**
 * One row for each vote.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class votes extends base {
    /**
     * Table for one teacher.
     *
     * @param activity $activity
     * @param pool $pool Pool of the teacher
     * @param int $group 0 for all groups the teacher sees
     * @param string $download File type, empty for the page
     */
    public function __construct(activity $activity, pool $pool, int $group, string $download) {
        parent::__construct('mod_peercheck_votes');
        $this->is_downloading($download, clean_filename($activity->record->name), get_string('comparisons', 'mod_peercheck'));
        $columns = [
            'fullname' => get_string('fullname'),
            'preferredalias' => get_string('preferredcolumn', 'mod_peercheck'),
            'otheralias' => get_string('othercolumn', 'mod_peercheck'),
            'reason' => get_string('reason', 'mod_peercheck'),
            'dwellseconds' => get_string('dwellseconds', 'mod_peercheck'),
            'timedecided' => get_string('date'),
        ];
        $this->define_columns(array_keys($columns));
        $this->define_headers(array_values($columns));
        $this->sortable(true, 'timedecided', SORT_DESC);
        $this->no_sorting('reason');
        $this->collapsible(false);
        $this->column_class('reason', 'mpc-wide');
        $this->set_attribute('class', 'generaltable mpc-report-table');

        $names = \core_user\fields::for_name()->get_sql('u')->selects;
        [$groups, $params] = $pool->sql('c.reviewerid', $group);
        $from = '{peercheck_comparisons} c
            JOIN {user} u ON u.id = c.reviewerid
       LEFT JOIN {peercheck_submissions} w ON w.id = c.winnerid
       LEFT JOIN {peercheck_submissions} o
                 ON o.id = CASE WHEN c.winnerid = c.submissionaid THEN c.submissionbid ELSE c.submissionaid END';
        $where = "c.peercheckid = :peercheckid AND c.timedecided > 0 AND $groups";
        $params['peercheckid'] = $activity->id;
        $fields = "c.id, c.rationale, c.starterchip, c.dwellseconds, c.timedecided, c.reviewerid $names,
            w.aliasname AS preferredalias, o.aliasname AS otheralias";
        $this->set_sql($fields, $from, $where, $params);
        $this->useridfield = 'reviewerid';
    }

    /**
     * Pseudonym of the preferred response.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_preferredalias(\stdClass $row): string {
        return $this->text($row->preferredalias ?? '-');
    }

    /**
     * Pseudonym of the other response.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_otheralias(\stdClass $row): string {
        return $this->text($row->otheralias ?? '-');
    }

    /**
     * Reason for the vote.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_reason(\stdClass $row): string {
        return $this->text(insights::reason_text($row));
    }

    /**
     * Seconds the pair was open.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_dwellseconds(\stdClass $row): string {
        return $this->is_downloading() ? (string) $row->dwellseconds : format_time((int) $row->dwellseconds);
    }

    /**
     * Date of the vote.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_timedecided(\stdClass $row): string {
        return $this->time((int) $row->timedecided);
    }
}

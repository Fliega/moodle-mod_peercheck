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
use mod_peercheck\local\interactions;
use mod_peercheck\local\pool;

/**
 * One row for each learner.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class learners extends base {
    /**
     * Table for one teacher.
     *
     * @param activity $activity
     * @param pool $pool Pool of the teacher
     * @param int $group 0 for all groups the teacher sees
     * @param string $download File type, empty for the page
     */
    public function __construct(activity $activity, pool $pool, int $group, string $download) {
        parent::__construct('mod_peercheck_learners');
        $this->is_downloading($download, clean_filename($activity->record->name), get_string('learners', 'mod_peercheck'));
        $k12 = $activity->is_k12();
        $columns = [
            'fullname' => get_string('fullname'),
            'state' => get_string('status'),
            'aliasname' => get_string('pseudonym', 'mod_peercheck'),
        ];
        $columns += $this->is_downloading() ? [] : ['actions' => get_string('response', 'mod_peercheck')];
        $columns += [
            'decided' => get_string('comparisons', 'mod_peercheck'),
            'percentile' => get_string('percentile', 'mod_peercheck'),
        ];
        $columns += $k12 ? [] : ['confidencepct' => get_string('confidenceshort', 'mod_peercheck')];
        $columns += [
            'agreement' => get_string('agreement', 'mod_peercheck'),
            'draftseconds' => get_string('draftseconds', 'mod_peercheck'),
            'pasteflags' => get_string('pasteflags', 'mod_peercheck'),
            'flags' => get_string('flags', 'mod_peercheck'),
        ];
        $this->define_columns(array_keys($columns));
        $this->define_headers(array_values($columns));
        $this->sortable(true, 'lastname');
        $this->no_sorting('actions');
        $this->collapsible(false);
        $this->set_attribute('class', 'generaltable mpc-report-table');

        $names = \core_user\fields::for_name()->get_sql('u')->selects;
        [$enrolled, $params] = get_enrolled_sql($activity->context, 'mod/peercheck:submit', 0, true);
        [$groups, $groupparams] = $pool->sql('u.id', $group);
        $this->set_sql(
            "u.id $names, s.id AS submissionid, s.token, s.submitted, s.hidden, s.overtime,
             s.aliasname, s.percentile, s.confidencepct,
             s.agreement, s.draftseconds, s.pasteflags, s.timesubmitted,
             (SELECT COUNT(1) FROM {peercheck_comparisons} c
               WHERE c.peercheckid = :id1 AND c.reviewerid = u.id AND c.timedecided > 0) AS decided,
             (SELECT COUNT(1) FROM {peercheck_interactions} i WHERE i.submissionid = s.id AND i.type = :flag) AS flags,
             CASE WHEN s.submitted = 1 THEN 2 WHEN s.id IS NOT NULL THEN 1 ELSE 0 END AS state",
            '{user} u LEFT JOIN {peercheck_submissions} s ON s.userid = u.id AND s.peercheckid = :id2',
            "u.deleted = 0 AND (s.id IS NOT NULL OR u.id IN ($enrolled)) AND $groups",
            ['id1' => $activity->id, 'id2' => $activity->id, 'flag' => interactions::FLAG] + $params + $groupparams
        );
        $this->set_count_sql(
            "SELECT COUNT(1)
               FROM {user} u
          LEFT JOIN {peercheck_submissions} s ON s.userid = u.id AND s.peercheckid = :id2
              WHERE u.deleted = 0 AND (s.id IS NOT NULL OR u.id IN ($enrolled)) AND $groups",
            ['id2' => $activity->id] + $params + $groupparams
        );
    }

    /**
     * How far the learner is.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_state(\stdClass $row): string {
        $key = ['statusnone', 'statusdraft', 'statussubmitted'][(int) $row->state];
        $parts = [get_string($row->hidden ? 'statushidden' : $key, 'mod_peercheck')];
        if ($row->submitted) {
            $parts[] = $this->time((int) $row->timesubmitted);
        }
        if ($row->overtime) {
            $parts[] = get_string('overtime', 'mod_peercheck');
        }
        return implode(', ', $parts);
    }

    /**
     * Pseudonym.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_aliasname(\stdClass $row): string {
        return $this->text($row->aliasname ?? '-');
    }

    /**
     * Position in the cohort.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_percentile(\stdClass $row): string {
        return $row->percentile === null ? '-' : format_float((float) $row->percentile, 0);
    }

    /**
     * Confidence of the learner.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_confidencepct(\stdClass $row): string {
        return $row->confidencepct === null ? '-' : $row->confidencepct . '%';
    }

    /**
     * Share of votes that match the cohort.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_agreement(\stdClass $row): string {
        return $row->agreement === null ? '-' : format_float((float) $row->agreement, 0) . '%';
    }

    /**
     * Time for writing.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_draftseconds(\stdClass $row): string {
        if (!$row->submissionid) {
            return '-';
        }
        return $this->is_downloading() ? (string) $row->draftseconds : format_time((int) $row->draftseconds);
    }

    /**
     * Number of large pastes.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_pasteflags(\stdClass $row): string {
        return $row->submissionid ? (string) $row->pasteflags : '-';
    }

    /**
     * Number of reports by peers.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_flags(\stdClass $row): string {
        return $row->submissionid ? (string) $row->flags : '-';
    }

    /**
     * Button that opens the response.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_actions(\stdClass $row): string {
        if (!$row->submitted) {
            return '';
        }
        return \core\output\html_writer::tag('button', get_string('openresponse', 'mod_peercheck'), [
            'type' => 'button',
            'class' => 'btn btn-secondary btn-sm',
            'data-mpc' => 'open',
            'data-id' => $row->token,
            'aria-label' => get_string('readfulllabel', 'mod_peercheck', $row->aliasname),
        ]);
    }
}

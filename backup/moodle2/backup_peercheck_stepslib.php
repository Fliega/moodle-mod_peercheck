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

/**
 * Structure of the backup of a PeerCheck activity.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_peercheck_activity_structure_step extends backup_activity_structure_step {
    /**
     * The activity and, with user data, responses, votes and interactions.
     *
     * @return backup_nested_element
     */
    protected function define_structure(): backup_nested_element {
        $activity = new backup_nested_element('peercheck', ['id'], [
            'name', 'intro', 'introformat', 'classmode', 'preset', 'compareprompt', 'requiredpairs', 'minwords', 'maxwords',
            'timelimit', 'revisiontime', 'weightsub', 'weightrev', 'weightqual', 'grade', 'timeopen', 'timesubmitclose',
            'timeclose', 'completionsubmitandreview', 'reliability', 'timecalculated', 'timefinalised', 'timemodified',
        ]);
        $submissions = new backup_nested_element('submissions');
        $submission = new backup_nested_element('submission', ['id'], [
            'userid', 'aliasname', 'submitted', 'hidden', 'headline', 'content', 'contentformat', 'confidencepct', 'draftseconds',
            'pasteflags', 'overtime', 'elorating', 'percentile', 'comparisoncount', 'wincount', 'upvotecount', 'discussioncount',
            'reviewerweight', 'agreement', 'isinstructorpick', 'revisedcontent', 'timerevisionstarted', 'timerevised',
            'timecreated', 'timesubmitted', 'timemodified',
        ]);
        $comparisons = new backup_nested_element('comparisons');
        $comparison = new backup_nested_element('comparison', ['id'], [
            'reviewerid', 'submissionaid', 'submissionbid', 'winnerid', 'rationale', 'starterchip', 'dwellseconds', 'timecreated',
            'timedecided',
        ]);
        $interactions = new backup_nested_element('interactions');
        $interaction = new backup_nested_element('interaction', ['id'], [
            'submissionid', 'userid', 'parentid', 'type', 'content', 'timecreated',
        ]);
        // The order matters for the restore: votes and interactions refer to responses.
        $activity->add_child($submissions);
        $submissions->add_child($submission);
        $activity->add_child($comparisons);
        $comparisons->add_child($comparison);
        $activity->add_child($interactions);
        $interactions->add_child($interaction);

        $activity->set_source_table('peercheck', ['id' => backup::VAR_ACTIVITYID]);
        if ($this->get_setting_value('userinfo')) {
            $submission->set_source_table('peercheck_submissions', ['peercheckid' => backup::VAR_PARENTID], 'id ASC');
            $comparison->set_source_sql(
                'SELECT * FROM {peercheck_comparisons} WHERE peercheckid = ? AND timedecided > 0 ORDER BY id',
                [backup::VAR_PARENTID]
            );
            $interaction->set_source_sql(
                'SELECT i.*
                   FROM {peercheck_interactions} i
                   JOIN {peercheck_submissions} s ON s.id = i.submissionid
                  WHERE s.peercheckid = ?
               ORDER BY i.id',
                [backup::VAR_PARENTID]
            );
        }
        $activity->annotate_ids('scale', 'grade');
        $submission->annotate_ids('user', 'userid');
        $comparison->annotate_ids('user', 'reviewerid');
        $interaction->annotate_ids('user', 'userid');
        $activity->annotate_files('mod_peercheck', 'intro', null);
        return $this->prepare_activity_structure($activity);
    }
}

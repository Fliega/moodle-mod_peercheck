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

use mod_peercheck\local\alias;
use mod_peercheck\local\comparisons;
use mod_peercheck\local\interactions;
use mod_peercheck\local\presets;
use mod_peercheck\local\text;

/**
 * Structure of the restore of a PeerCheck activity. A backup file can be edited, so every value is checked.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_peercheck_activity_structure_step extends restore_activity_structure_step {
    /**
     * What is read.
     *
     * @return restore_path_element[]
     */
    protected function define_structure(): array {
        $paths = [new restore_path_element('peercheck', '/activity/peercheck')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('peercheck_submission', '/activity/peercheck/submissions/submission');
            $paths[] = new restore_path_element('peercheck_comparison', '/activity/peercheck/comparisons/comparison');
            $paths[] = new restore_path_element('peercheck_interaction', '/activity/peercheck/interactions/interaction');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Whole number within limits.
     *
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @return int
     */
    private static function number($value, int $min, int $max): int {
        return max($min, min($max, (int) $value));
    }

    /**
     * Number with decimals within limits, null stays null.
     *
     * @param mixed $value
     * @param float $min
     * @param float $max
     * @return float|null
     */
    private static function decimal($value, float $min, float $max): ?float {
        return $value === null || $value === '' ? null : max($min, min($max, (float) $value));
    }

    /**
     * Text without broken characters, cut to a length.
     *
     * @param mixed $value
     * @param int $max
     * @return string
     */
    private static function string($value, int $max): string {
        return core_text::substr(text::normalise((string) $value), 0, $max);
    }

    /**
     * Adds the activity.
     *
     * @param array $data
     */
    protected function process_peercheck($data): void {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->name = self::string($data->name, 255);
        $data->classmode = $data->classmode === presets::K12 ? presets::K12 : presets::HIGHERED;
        $data->preset = isset(presets::all()[$data->preset]) ? $data->preset : null;
        $data->compareprompt = self::string(clean_param($data->compareprompt, PARAM_TEXT), 255);
        $data->requiredpairs = self::number($data->requiredpairs, 1, 10);
        $data->minwords = self::number($data->minwords, 0, 5000);
        $data->maxwords = self::number($data->maxwords, 0, 5000);
        $data->timelimit = self::number($data->timelimit, 0, DAYSECS);
        $data->revisiontime = self::number($data->revisiontime, 0, DAYSECS);
        $weights = [(int) $data->weightsub, (int) $data->weightrev, (int) $data->weightqual];
        if (min($weights) < 0 || array_sum($weights) !== 100) {
            [$data->weightsub, $data->weightrev, $data->weightqual] = [40, 40, 20];
        }
        $data->grade = (int) $data->grade;
        if ($data->grade < 0) {
            $data->grade = -(int) $this->get_mappingid('scale', -$data->grade, 0);
        }
        foreach (['timeopen', 'timesubmitclose', 'timeclose'] as $field) {
            $data->$field = $this->apply_date_offset($data->$field);
        }
        $data->reliability = self::decimal($data->reliability, 0, 1);
        if (!$this->get_setting_value('userinfo') || (int) $data->timeclose > time()) {
            $data->reliability = null;
            $data->timecalculated = 0;
            $data->timefinalised = 0;
        }
        $this->apply_activity_instance($DB->insert_record('peercheck', $data));
    }

    /**
     * Adds a response. Responses of people who are not restored are left out.
     *
     * @param array $data
     */
    protected function process_peercheck_submission($data): void {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;
        $data->peercheckid = $this->get_new_parentid('peercheck');
        $data->userid = $this->get_mappingid('user', $data->userid);
        $own = ['peercheckid' => $data->peercheckid, 'userid' => $data->userid];
        if (!$data->userid || $DB->record_exists('peercheck_submissions', $own)) {
            return;
        }
        $data->aliasname = self::string(clean_param($data->aliasname, PARAM_TEXT), 100);
        $taken = ['peercheckid' => $data->peercheckid, 'aliasname' => $data->aliasname];
        if ($data->aliasname === '' || $DB->record_exists('peercheck_submissions', $taken)) {
            $data->aliasname = alias::create((int) $data->peercheckid);
        }
        $data->token = alias::token((int) $data->peercheckid);
        $data->headline = self::string($data->headline, text::MAX_HEADLINE);
        $data->content = self::string($data->content, text::MAX_CONTENT);
        $data->revisedcontent = self::string($data->revisedcontent, text::MAX_CONTENT);
        $data->contentformat = FORMAT_MARKDOWN;
        foreach (['submitted', 'hidden', 'overtime', 'isinstructorpick'] as $flag) {
            $data->$flag = (int) !empty($data->$flag);
        }
        $data->confidencepct = is_numeric($data->confidencepct) ? self::number($data->confidencepct, 0, 100) : null;
        $data->elorating = self::decimal($data->elorating, -99999, 99999) ?? 1500;
        $data->percentile = self::decimal($data->percentile, 0, 100);
        $data->agreement = self::decimal($data->agreement, 0, 100);
        $data->reviewerweight = self::decimal($data->reviewerweight, 0, 1) ?? 1;
        $this->set_mapping('peercheck_submissions', $oldid, $DB->insert_record('peercheck_submissions', $data));
    }

    /**
     * Adds a vote. A response that is missing here becomes 0, as after the deletion of a person.
     *
     * @param array $data
     */
    protected function process_peercheck_comparison($data): void {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;
        if (!in_array($data->winnerid, [$data->submissionaid, $data->submissionbid]) || !$data->timedecided) {
            return;
        }
        $data->peercheckid = $this->get_new_parentid('peercheck');
        foreach (['submissionaid', 'submissionbid', 'winnerid'] as $field) {
            $data->$field = (int) $this->get_mappingid('peercheck_submissions', $data->$field, 0);
        }
        $data->reviewerid = (int) $this->get_mappingid('user', $data->reviewerid, 0);
        $data->rationale = $data->reviewerid ? self::string($data->rationale, text::MAX_NOTE) : '';
        $data->starterchip = in_array($data->starterchip, comparisons::CHIPS, true) ? $data->starterchip : null;
        $data->dwellseconds = self::number($data->dwellseconds, 0, YEARSECS);
        $this->set_mapping('peercheck_comparisons', $oldid, $DB->insert_record('peercheck_comparisons', $data));
    }

    /**
     * Adds an upvote, a question, a reply or a flag.
     *
     * @param array $data
     */
    protected function process_peercheck_interaction($data): void {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;
        $types = [interactions::UPVOTE, interactions::QUESTION, interactions::REPLY, interactions::FLAG];
        $data->submissionid = (int) $this->get_mappingid('peercheck_submissions', $data->submissionid, 0);
        $data->userid = (int) $this->get_mappingid('user', $data->userid, 0);
        if (!$data->submissionid || !$data->userid || !in_array($data->type, $types, true)) {
            return;
        }
        $data->parentid = $data->parentid ? (int) $this->get_mappingid('peercheck_interaction', $data->parentid, 0) : 0;
        $data->content = $data->content === null ? null : self::string($data->content, interactions::MAX_LENGTH);
        $this->set_mapping('peercheck_interaction', $oldid, $DB->insert_record('peercheck_interactions', $data));
    }

    /**
     * Counts upvotes and questions again, and restores the files of the description.
     */
    protected function after_execute(): void {
        global $DB;
        $conditions = ['peercheckid' => $this->get_new_parentid('peercheck')];
        foreach ($DB->get_records('peercheck_submissions', $conditions, 'id', 'id') as $row) {
            interactions::count((int) $row->id);
        }
        $this->add_related_files('mod_peercheck', 'intro', null);
    }
}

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

namespace mod_peercheck\output;

use mod_peercheck\local\activity;
use mod_peercheck\local\comparisons;
use mod_peercheck\local\insights;
use mod_peercheck\local\progress;
use mod_peercheck\local\studypack;
use mod_peercheck\local\submissions;
use mod_peercheck\local\text;

/**
 * Page of a learner. Only the part for the current state is built.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page {
    /** @var progress */
    private readonly progress $progress;

    /**
     * Page of one person.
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
        $this->progress = new progress($activity, $userid);
    }

    /**
     * HTML of the current state.
     *
     * @param \renderer_base $output
     * @return string
     */
    public function render(\renderer_base $output): string {
        $state = $this->progress->state();
        [$template, $data] = match ($state) {
            progress::DRAFTING => ['drafting', $this->drafting()],
            progress::COMPARING => ['comparing', $this->comparing()],
            progress::INSIGHTS => ['insights', $this->insights()],
            progress::START => ['start', $this->start()],
            default => ['notice', $this->notice($state)],
        };
        return $output->render_from_template('mod_peercheck/' . $template, $data + $this->steps($state));
    }

    /**
     * Data for the three steps at the top.
     *
     * @param string $state
     * @return array
     */
    private function steps(string $state): array {
        $done = 0;
        if ($this->progress->has_submitted()) {
            $done = $this->progress->is_unlocked() ? 3 : 1;
        }
        $steps = [];
        foreach (['write', 'compare', 'insights'] as $number => $name) {
            $steps[] = [
                'number' => $number + 1,
                'label' => get_string('step_' . $name, 'mod_peercheck'),
                'done' => $done > $number,
                'current' => $done === $number,
            ];
        }
        return [
            'state' => $state,
            'steps' => $steps,
            'progress' => get_string('stepsdone', 'mod_peercheck', $done),
            'alias' => $this->progress->submission->aliasname ?? '',
            'k12' => $this->activity->is_k12(),
        ];
    }

    /**
     * Data before the time limit starts.
     *
     * @return array
     */
    private function start(): array {
        return ['limit' => get_string('timelimitinfo', 'mod_peercheck', format_time($this->activity->time_limit()))];
    }

    /**
     * Data for writing.
     *
     * @return array
     */
    private function drafting(): array {
        $record = $this->activity->record;
        $row = $this->progress->submission;
        $limit = $this->activity->time_limit();
        $left = $limit && $row ? (int) $row->timecreated + $limit - activity::now() : 0;
        $rule = match (true) {
            $record->minwords && $record->maxwords => 'wordsbetween',
            (bool) $record->minwords => 'wordsmin',
            (bool) $record->maxwords => 'wordsmax',
            default => 'wordsany',
        };
        return [
            'headline' => (string) ($row->headline ?? ''),
            'content' => (string) ($row->content ?? ''),
            'confidence' => $row->confidencepct ?? 50,
            'confidenceset' => isset($row->confidencepct),
            'pasteflags' => (int) ($row->pasteflags ?? 0),
            'draftseconds' => (int) ($row->draftseconds ?? 0),
            'maxheadline' => text::MAX_HEADLINE,
            'maxcontent' => text::MAX_CONTENT,
            'minwords' => max(1, (int) $record->minwords),
            'maxwords' => (int) $record->maxwords,
            'wordrule' => get_string($rule, 'mod_peercheck', ['min' => $record->minwords, 'max' => $record->maxwords]),
            'timed' => (bool) $limit,
            'secondsleft' => $left,
            'pairs' => (int) $record->requiredpairs,
        ];
    }

    /**
     * Data for a pair.
     *
     * @return array
     */
    private function comparing(): array {
        $pair = (new comparisons($this->activity, $this->userid))->current();
        if (!$pair) {
            throw new \moodle_exception('error_pairgone', 'mod_peercheck');
        }
        $responses = [];
        foreach (['a' => $pair->a, 'b' => $pair->b] as $letter => $row) {
            $responses[] = [
                'id' => (int) $row->token,
                'letter' => strtoupper($letter),
                'headline' => $row->headline,
                'content' => text::render((string) $row->content, $this->activity->context),
            ];
        }
        $chips = [];
        foreach (comparisons::CHIPS as $chip) {
            $chips[] = ['chip' => $chip, 'label' => get_string('chip_' . $chip, 'mod_peercheck')];
        }
        $required = $this->progress->required();
        $number = $this->progress->decided + 1;
        return [
            'comparisonid' => (int) $pair->id,
            'prompt' => $this->activity->compare_prompt(),
            'responses' => $responses,
            'chips' => $chips,
            'minrationale' => comparisons::MIN_RATIONALE,
            'maxrationale' => text::MAX_NOTE,
            'wait' => max(0, comparisons::min_dwell() - (activity::now() - (int) $pair->timecreated)),
            'counter' => get_string('paircounter', 'mod_peercheck', ['number' => $number, 'total' => $required]),
            'percent' => $required ? (int) round(100 * ($number - 1) / $required) : 0,
        ];
    }

    /**
     * Data for the results.
     *
     * @return array
     */
    private function insights(): array {
        $submission = $this->progress->submission;
        $insights = new insights($this->activity, $this->userid);
        $pack = new studypack($this->activity, $this->userid);
        $calibration = $this->activity->is_k12() ? null : $insights->calibration($submission);
        return [
            'calibration' => $calibration ? $calibration + [
                'verdictname' => get_string('verdict_' . $calibration['verdict'], 'mod_peercheck'),
                'verdicttext' => get_string('verdict_' . $calibration['verdict'] . '_desc', 'mod_peercheck'),
                'well' => $calibration['verdict'] === 'well',
                'topname' => $calibration['top'] <= 50 ? get_string('topshare', 'mod_peercheck', $calibration['top']) : '',
                'final' => (bool) $this->activity->record->timefinalised,
            ] : false,
            'ownid' => (int) $submission->token,
            'reasons' => $insights->reasons($submission),
            'hasreasons' => (bool) $insights->reasons($submission, 1),
            'pack' => $pack->is_available(),
            'packurl' => (new \core\url('/mod/peercheck/studypack.php', ['id' => $this->activity->cm->id]))->out(false),
            'packpdf' => (new \core\url('/mod/peercheck/studypack.php', ['id' => $this->activity->cm->id, 'pdf' => 1]))->out(false),
            'packdate' => $this->activity->record->timeclose ? userdate($this->activity->record->timeclose) : '',
            'revision' => $this->revision($submission),
            'feed' => (new feed($this->activity, $this->userid))->export('top', 0),
        ];
    }

    /**
     * Data for the revision in the mode for schools.
     *
     * @param \stdClass $submission
     * @return array|false
     */
    private function revision(\stdClass $submission): array|false {
        $time = $this->activity->revision_time();
        if (!$time) {
            return false;
        }
        $left = submissions::revision_left($submission, $this->activity);
        $revised = (string) $submission->revisedcontent;
        return [
            'time' => format_time($time),
            'canstart' => $left === null && !$this->activity->has_closed(),
            'running' => (bool) $left,
            'secondsleft' => (int) $left,
            'content' => $revised !== '' ? $revised : (string) $submission->content,
            'original' => text::render((string) $submission->content, $this->activity->context),
            'revised' => $revised !== '' ? text::render($revised, $this->activity->context) : '',
        ];
    }

    /**
     * Data for states with nothing to do.
     *
     * @param string $state
     * @return array
     */
    private function notice(string $state): array {
        $record = $this->activity->record;
        $name = $state;
        if ($state === progress::MISSED) {
            $name = $this->progress->has_submitted() ? 'missedpairs' : 'missedresponse';
        } else if ($state === progress::WAITING && $this->progress->pool->groups() === []) {
            $name = 'nogroup';
        }
        return [
            'title' => get_string('notice_' . $name, 'mod_peercheck'),
            'text' => get_string('notice_' . $name . '_desc', 'mod_peercheck', userdate((int) $record->timeopen)),
            'waiting' => $name === progress::WAITING,
        ];
    }
}

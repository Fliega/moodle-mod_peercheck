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
 * One activity with its course module and context.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity {
    /** @var int */
    public readonly int $id;

    /** @var \core\context\module */
    public readonly \core\context\module $context;

    /**
     * Use the functions below to create one.
     *
     * @param \stdClass $record Row of the activity
     * @param \cm_info $cm
     */
    public function __construct(
        /** @var \stdClass Row of the activity */
        public readonly \stdClass $record,
        /** @var \cm_info */
        public readonly \cm_info $cm
    ) {
        $this->id = (int) $record->id;
        $this->context = \core\context\module::instance($cm->id);
    }

    /**
     * Loads an activity by its course module.
     *
     * @param int $cmid
     * @return self
     */
    public static function from_cmid(int $cmid): self {
        global $DB;
        [, $cm] = get_course_and_cm_from_cmid($cmid, 'peercheck');
        return new self($DB->get_record('peercheck', ['id' => $cm->instance], '*', MUST_EXIST), $cm);
    }

    /**
     * Loads an activity by its row.
     *
     * @param \stdClass $record
     * @return self|null Null if the course module is gone
     */
    public static function from_record(\stdClass $record): ?self {
        $instances = get_fast_modinfo((int) $record->course)->get_instances_of('peercheck');
        return isset($instances[$record->id]) ? new self($record, $instances[$record->id]) : null;
    }

    /**
     * Current time.
     *
     * @return int
     */
    public static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }

    /**
     * Whether the activity uses the guided mode for schools.
     *
     * @return bool
     */
    public function is_k12(): bool {
        return $this->record->classmode === presets::K12;
    }

    /**
     * Seconds for writing, 0 without a limit.
     *
     * @return int
     */
    public function time_limit(): int {
        return $this->is_k12() ? (int) $this->record->timelimit : 0;
    }

    /**
     * Seconds for the revision, 0 without one.
     *
     * @return int
     */
    public function revision_time(): int {
        return $this->is_k12() ? (int) $this->record->revisiontime : 0;
    }

    /**
     * Whether the activity has started.
     *
     * @return bool
     */
    public function has_opened(): bool {
        return (int) $this->record->timeopen <= self::now();
    }

    /**
     * Whether the activity is over.
     *
     * @return bool
     */
    public function has_closed(): bool {
        return $this->record->timeclose && (int) $this->record->timeclose <= self::now();
    }

    /**
     * Whether learners can compare now.
     *
     * @return bool
     */
    public function is_open(): bool {
        return $this->has_opened() && !$this->has_closed();
    }

    /**
     * Whether responses are accepted now.
     *
     * @return bool
     */
    public function accepts_responses(): bool {
        $due = (int) $this->record->timesubmitclose;
        return $this->is_open() && (!$due || $due > self::now());
    }

    /**
     * Question above each pair.
     *
     * @return string Plain text
     */
    public function compare_prompt(): string {
        $prompt = trim((string) $this->record->compareprompt);
        return $prompt !== '' ? $prompt : get_string('compareprompt_' . $this->record->classmode, 'mod_peercheck');
    }

    /**
     * Address of the activity.
     *
     * @return \core\url
     */
    public function url(): \core\url {
        return new \core\url('/mod/peercheck/view.php', ['id' => $this->cm->id]);
    }

    /**
     * Lock for one person or for the whole activity.
     *
     * @param string $name
     * @return \core\lock\lock
     */
    public function lock(string $name): \core\lock\lock {
        $lock = \core\lock\lock_config::get_lock_factory('mod_peercheck')->get_lock($this->id . '_' . $name, 10);
        if (!$lock) {
            throw new \moodle_exception('error_busy', 'mod_peercheck');
        }
        return $lock;
    }

    /**
     * Deletes responses, votes and everything written about them.
     *
     * @param int $id Activity
     */
    public static function delete_user_data(int $id): void {
        global $DB;
        $select = 'submissionid IN (SELECT id FROM {peercheck_submissions} WHERE peercheckid = ?)';
        $DB->delete_records_select('peercheck_interactions', $select, [$id]);
        $DB->delete_records('peercheck_comparisons', ['peercheckid' => $id]);
        $DB->delete_records('peercheck_submissions', ['peercheckid' => $id]);
    }
}

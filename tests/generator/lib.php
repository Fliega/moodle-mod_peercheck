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
 * Creates activities, responses and votes for tests.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_peercheck_generator extends testing_module_generator {
    #[\Override]
    public function create_instance($record = null, ?array $options = null) {
        $record = (array) $record + ['grade' => 100];
        return parent::create_instance($record, $options);
    }

    /**
     * Creates a response.
     *
     * @param array $data peercheckid and userid, and any other column
     * @return \stdClass Row of the response
     */
    public function create_submission(array $data): \stdClass {
        global $DB;
        $time = \core\di::get(\core\clock::class)->time();
        $data += [
            'submitted' => 1,
            'headline' => 'Key takeaway',
            'content' => 'A response with a few words.',
            'contentformat' => FORMAT_MARKDOWN,
            'confidencepct' => 50,
            'timecreated' => $time,
            'timesubmitted' => $time,
            'timemodified' => $time,
        ];
        $data['aliasname'] ??= \mod_peercheck\local\alias::create((int) $data['peercheckid']);
        $data['token'] ??= \mod_peercheck\local\alias::token((int) $data['peercheckid']);
        return $DB->get_record('peercheck_submissions', ['id' => $DB->insert_record('peercheck_submissions', $data)]);
    }

    /**
     * Creates a vote. The ratings stay as they are.
     *
     * @param array $data peercheckid, reviewerid, winnerid and loserid, and any other column
     * @return int Id
     */
    public function create_comparison(array $data): int {
        global $DB;
        $time = \core\di::get(\core\clock::class)->time();
        $data += [
            'submissionaid' => $data['winnerid'],
            'submissionbid' => $data['loserid'],
            'rationale' => 'It explains the reasons and names a source for each of them.',
            'dwellseconds' => 30,
            'timecreated' => $time,
            'timedecided' => $time,
        ];
        unset($data['loserid']);
        return $DB->insert_record('peercheck_comparisons', $data);
    }
}

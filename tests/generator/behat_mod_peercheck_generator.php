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
 * Data for Behat scenarios.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_peercheck_generator extends behat_generator_base {
    /**
     * What can be created.
     *
     * @return array[]
     */
    protected function get_creatable_entities(): array {
        return [
            'responses' => [
                'singular' => 'response',
                'datagenerator' => 'submission',
                'required' => ['activity', 'user', 'headline'],
                'switchids' => ['activity' => 'peercheckid', 'user' => 'userid'],
            ],
            'comparisons' => [
                'singular' => 'comparison',
                'datagenerator' => 'comparison',
                'required' => ['activity', 'user', 'winner', 'loser'],
                'switchids' => ['activity' => 'peercheckid', 'user' => 'reviewerid', 'winner' => 'winnerid', 'loser' => 'loserid'],
            ],
        ];
    }

    /**
     * Id of an activity.
     *
     * @param string $idnumber
     * @return int
     */
    protected function get_activity_id(string $idnumber): int {
        return (int) $this->get_cm_by_activity_name('peercheck', $idnumber)->instance;
    }

    /**
     * Id of a response by its headline.
     *
     * @param string $headline
     * @return int
     */
    protected function get_winner_id(string $headline): int {
        global $DB;
        return (int) $DB->get_field('peercheck_submissions', 'id', ['headline' => $headline], MUST_EXIST);
    }

    /**
     * Id of a response by its headline.
     *
     * @param string $headline
     * @return int
     */
    protected function get_loser_id(string $headline): int {
        return $this->get_winner_id($headline);
    }
}

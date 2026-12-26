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

namespace mod_peercheck\event;

/**
 * A teacher has picked, hidden or shown a response.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class response_moderated extends \core\event\base {
    /**
     * Sets the kind of event.
     */
    protected function init(): void {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'peercheck_submissions';
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('event_response_moderated', 'mod_peercheck');
    }

    /**
     * What happened.
     *
     * @return string
     */
    public function get_description(): string {
        return "The user with id '$this->userid' used the action '{$this->other['action']}' on the response" .
            " with id '$this->objectid' in the PeerCheck activity with course module id '$this->contextinstanceid'.";
    }

    /**
     * Address of the activity.
     *
     * @return \core\url
     */
    public function get_url(): \core\url {
        return new \core\url('/mod/peercheck/report.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Table of the object for restored logs.
     *
     * @return array
     */
    public static function get_objectid_mapping(): array {
        return ['db' => 'peercheck_submissions', 'restore' => 'peercheck_submissions'];
    }

    /**
     * The action holds no ids.
     *
     * @return bool
     */
    public static function get_other_mapping(): bool {
        return false;
    }
}

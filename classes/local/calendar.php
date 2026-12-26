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
 * Calendar entries for the due date and the end of the activity.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class calendar {
    /** @var string Responses are due */
    public const DUE = 'due';

    /** @var string The activity ends */
    public const CLOSE = 'close';

    /**
     * Creates, changes or deletes the entries of an activity.
     *
     * @param \stdClass $record Row of the activity
     * @param int $cmid
     */
    public static function refresh(\stdClass $record, int $cmid): void {
        self::entry($record, $cmid, self::DUE, (int) ($record->timesubmitclose ?? 0));
        self::entry($record, $cmid, self::CLOSE, (int) ($record->timeclose ?? 0));
    }

    /**
     * Creates, changes or deletes one entry.
     *
     * @param \stdClass $record Row of the activity
     * @param int $cmid
     * @param string $type
     * @param int $time 0 for no entry
     */
    private static function entry(\stdClass $record, int $cmid, string $type, int $time): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/calendar/lib.php');
        $conditions = ['modulename' => 'peercheck', 'instance' => $record->id, 'eventtype' => $type];
        $id = $DB->get_field('event', 'id', $conditions);
        if (!$time) {
            if ($id) {
                \calendar_event::load($id)->delete();
            }
            return;
        }
        $event = (object) ($conditions + [
            'type' => CALENDAR_EVENT_TYPE_ACTION,
            'name' => get_string('calendar_' . $type, 'mod_peercheck', $record->name),
            'description' => format_module_intro('peercheck', $record, $cmid, false),
            'format' => FORMAT_HTML,
            'courseid' => $record->course,
            'groupid' => 0,
            'userid' => 0,
            'timestart' => $time,
            'timesort' => $time,
            'timeduration' => 0,
            'visible' => instance_is_visible('peercheck', $record),
        ]);
        if ($id) {
            \calendar_event::load($id)->update($event, false);
        } else {
            \calendar_event::create($event, false);
        }
    }

    /**
     * What a person can do about an entry.
     *
     * @param \calendar_event $event
     * @param \core_calendar\action_factory $factory
     * @param int $userid
     * @return \core_calendar\local\event\entities\action_interface|null Null if nothing is left to do
     */
    public static function action(
        \calendar_event $event,
        \core_calendar\action_factory $factory,
        int $userid
    ): ?\core_calendar\local\event\entities\action_interface {
        global $DB, $USER;
        $userid = $userid ?: (int) $USER->id;
        $cm = get_fast_modinfo($event->courseid, $userid)->instances['peercheck'][$event->instance] ?? null;
        if (!$cm || !$cm->uservisible || !has_capability('mod/peercheck:submit', $cm->context, $userid)) {
            return null;
        }
        $activity = new activity($DB->get_record('peercheck', ['id' => $event->instance], '*', MUST_EXIST), $cm);
        $progress = new progress($activity, $userid);
        if ($progress->is_unlocked() || ($event->eventtype === self::DUE && $progress->has_submitted())) {
            return null;
        }
        $name = get_string($progress->has_submitted() ? 'action_compare' : 'action_write', 'mod_peercheck');
        return $factory->create_instance($name, $activity->url(), 1, $activity->is_open());
    }
}

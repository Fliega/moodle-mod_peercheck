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
 * Grade from three parts: response, comparisons and position in the cohort.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grades {
    /**
     * Grade in percent. Without a position its weight is shared by the other parts.
     *
     * @param \stdClass $activity Row with the three weights
     * @param float $written Share of the response, 0 or 1
     * @param float $compared Share of the comparisons, 0 to 1
     * @param float|null $percentile Position from 0 to 100, null if nobody has compared the response
     * @return float|null Null if nothing can be graded
     */
    public static function percent(\stdClass $activity, float $written, float $compared, ?float $percentile): ?float {
        $sum = $activity->weightsub * $written + $activity->weightrev * min(1, $compared);
        $weights = $activity->weightsub + $activity->weightrev;
        if ($percentile !== null) {
            $sum += $activity->weightqual * $percentile / 100;
            $weights += $activity->weightqual;
        }
        return $weights > 0 ? 100 * $sum / $weights : null;
    }

    /**
     * Grades in the form the gradebook expects. Empty until the results are final.
     *
     * @param \stdClass $record Row of the activity
     * @param int $userid 0 for everybody
     * @return \stdClass[] By user
     */
    public static function for_gradebook(\stdClass $record, int $userid = 0): array {
        global $DB;
        $activity = $record->grade && !empty($record->timefinalised) ? activity::from_record($record) : null;
        if (!$activity) {
            return [];
        }
        $select = 'peercheckid = ? AND timedecided > 0 GROUP BY reviewerid';
        $decided = $DB->get_records_select_menu('peercheck_comparisons', $select, [$activity->id], '', 'reviewerid, COUNT(1)');
        $cohort = new cohort($activity);
        $grades = [];
        foreach ($cohort->submissions as $row) {
            if ($userid && (int) $row->userid !== $userid) {
                continue;
            }
            $required = (int) $record->requiredpairs;
            if (!$activity->accepts_responses()) {
                $others = count(array_diff_key($cohort->peers((int) $row->userid), [$row->id => true]));
                $required = min($required, intdiv($others * ($others - 1), 2));
            }
            $percent = self::percent(
                $record,
                $row->hidden ? 0 : 1,
                $required ? ($decided[$row->userid] ?? 0) / $required : 1,
                self::position($row)
            );
            if ($percent !== null) {
                $grades[$row->userid] = (object) [
                    'userid' => (int) $row->userid,
                    'rawgrade' => self::raw((int) $record->grade, $percent),
                ];
            }
        }
        return $grades;
    }

    /**
     * Position that counts for the grade. A response hidden by a teacher counts as the last one.
     *
     * @param \stdClass $row Row of the response
     * @return float|null
     */
    private static function position(\stdClass $row): ?float {
        if ($row->hidden) {
            return 0.0;
        }
        return $row->percentile === null ? null : (float) $row->percentile;
    }

    /**
     * Converts percent to points or to a step of a scale.
     *
     * @param int $grade Highest grade, or the negative id of a scale
     * @param float $percent
     * @return float
     */
    private static function raw(int $grade, float $percent): float {
        global $DB;
        if ($grade > 0) {
            return round($grade * $percent / 100, 5);
        }
        $steps = count(explode(',', (string) $DB->get_field('scale', 'scale', ['id' => -$grade], MUST_EXIST)));
        return (float) (1 + (int) round(($steps - 1) * $percent / 100));
    }

    /**
     * Whether the grade is hidden from the person. Rank and feed would give it away.
     *
     * @param activity $activity
     * @param int $userid
     * @return bool
     */
    public static function are_hidden(activity $activity, int $userid): bool {
        global $CFG;
        if (!$activity->record->grade) {
            return false;
        }
        require_once($CFG->libdir . '/gradelib.php');
        $grades = grade_get_grades($activity->record->course, 'mod', 'peercheck', $activity->id, $userid);
        $item = $grades->items[0] ?? null;
        return $item && (!empty($item->hidden) || !empty($item->grades[$userid]->hidden));
    }
}

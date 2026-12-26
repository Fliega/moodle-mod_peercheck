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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/tablelib.php');

/**
 * Shared parts of the tables in the report.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base extends \table_sql {
    /**
     * Text of a person for the page or for a file.
     *
     * @param string|null $text
     * @return string
     */
    protected function text(?string $text): string {
        $text = (string) $text;
        if (!$this->is_downloading()) {
            return s($text);
        }
        // A spreadsheet would run these as a formula.
        return $text !== '-' && preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
    }

    /**
     * Time for the page or for a file.
     *
     * @param int $time
     * @return string
     */
    protected function time(int $time): string {
        return $time ? userdate($time, get_string('strftimedatetimeshort', 'langconfig')) : '-';
    }

    /**
     * Name with a link to the profile.
     *
     * @param \stdClass $row
     * @return string
     */
    public function col_fullname($row): string {
        global $COURSE;
        $name = $this->text(fullname($row));
        if ($this->is_downloading()) {
            return $name;
        }
        $url = new \core\url('/user/view.php', ['id' => $row->{$this->useridfield}, 'course' => $COURSE->id]);
        return \core\output\html_writer::link($url, $name);
    }
}

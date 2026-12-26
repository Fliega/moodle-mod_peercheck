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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/peercheck/backup/moodle2/backup_peercheck_stepslib.php');

/**
 * Backup of the PeerCheck activity.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_peercheck_activity_task extends backup_activity_task {
    /**
     * There are no own settings.
     */
    protected function define_my_settings(): void {
    }

    /**
     * Steps of the backup.
     */
    protected function define_my_steps(): void {
        $this->add_step(new backup_peercheck_activity_structure_step('peercheck_structure', 'peercheck.xml'));
    }

    /**
     * Makes links to the activity independent of the site.
     *
     * @param string $content
     * @return string
     */
    public static function encode_content_links($content): string {
        global $CFG;
        $base = preg_quote($CFG->wwwroot . '/mod/peercheck', '/');
        $content = preg_replace("/({$base}\/index\.php\?id=)([0-9]+)/", '$@PEERCHECKINDEX*$2@$', $content);
        return preg_replace("/({$base}\/view\.php\?id=)([0-9]+)/", '$@PEERCHECKVIEWBYID*$2@$', $content);
    }
}

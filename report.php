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
 * Report for teachers.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_peercheck\event\report_viewed;
use mod_peercheck\local\activity;
use mod_peercheck\local\pool;
use mod_peercheck\table\learners;
use mod_peercheck\table\votes;

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$tab = optional_param('tab', 'learners', PARAM_ALPHA) === 'votes' ? 'votes' : 'learners';
$download = optional_param('download', '', PARAM_ALPHA);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'peercheck');
$url = new \core\url('/mod/peercheck/report.php', ['id' => $cm->id, 'tab' => $tab]);
$PAGE->set_url($url);
require_login($course, false, $cm);
$activity = activity::from_cmid((int) $cm->id);
require_capability('mod/peercheck:viewreport', $activity->context);

$group = (int) groups_get_activity_group($cm, true);
$pool = new pool($activity, (int) $USER->id);
$table = $tab === 'votes' ? new votes($activity, $pool, $group, $download) : new learners($activity, $pool, $group, $download);
$table->define_baseurl($url);
$table->show_download_buttons_at([TABLE_P_BOTTOM]);
report_viewed::create(['objectid' => $activity->id, 'context' => $activity->context])->trigger();
if ($table->is_downloading()) {
    $table->out(50, false);
    exit;
}

$PAGE->set_title(format_string($activity->record->name) . ': ' . get_string('report', 'mod_peercheck'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);
$PAGE->requires->js_call_amd('mod_peercheck/view', 'init', [(int) $cm->id, (int) $activity->context->id]);

$tabs = [];
foreach (['learners' => 'learners', 'votes' => 'comparisons'] as $name => $string) {
    $target = new \core\url('/mod/peercheck/report.php', ['id' => $cm->id, 'tab' => $name]);
    $tabs[] = new tabobject($name, $target, get_string($string, 'mod_peercheck'));
}
ob_start();
$table->out(50, false);
$html = ob_get_clean();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report', 'mod_peercheck'), 2);
echo $OUTPUT->tabtree($tabs, $tab);
groups_print_activity_menu($cm, $url);
$hint = get_string($tab === 'votes' ? 'reporthint_votes' : 'reporthint', 'mod_peercheck');
$hint = html_writer::tag('p', $hint, ['class' => 'mpc-help mpc-report-hint']);
echo $OUTPUT->render_from_template('mod_peercheck/view', ['content' => $hint . $html, 'reload' => true]);
echo $OUTPUT->footer();

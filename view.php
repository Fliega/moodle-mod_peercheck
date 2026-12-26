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
 * Page of the activity.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_peercheck\event\course_module_viewed;
use mod_peercheck\local\activity;
use mod_peercheck\output\feed;
use mod_peercheck\output\overview;
use mod_peercheck\output\page;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'peercheck');
$PAGE->set_url('/mod/peercheck/view.php', ['id' => $cm->id]);
require_login($course, true, $cm);
$activity = activity::from_cmid((int) $cm->id);
require_capability('mod/peercheck:view', $activity->context);

$event = course_module_viewed::create(['objectid' => $activity->id, 'context' => $activity->context]);
$event->add_record_snapshot('peercheck', $activity->record);
$event->trigger();
(new completion_info($course))->set_module_viewed($cm);

$PAGE->set_title(format_string($course->shortname) . ': ' . format_string($activity->record->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->requires->js_call_amd('mod_peercheck/view', 'init', [(int) $cm->id, (int) $activity->context->id]);

$staff = has_capability('mod/peercheck:viewreport', $activity->context);
$learner = !$staff && has_capability('mod/peercheck:submit', $activity->context);

echo $OUTPUT->header();
if ($staff) {
    $data = (new overview($activity, (int) $USER->id))->export();
    $data['feed'] = (new feed($activity, (int) $USER->id))->export('top', 0);
    $data['prompt'] = $activity->compare_prompt();
    $content = $OUTPUT->render_from_template('mod_peercheck/overview', $data);
} else if ($learner) {
    $content = (new page($activity, (int) $USER->id))->render($OUTPUT);
} else {
    $content = $OUTPUT->notification(get_string('notice_norole', 'mod_peercheck'), 'info', false);
}
echo $OUTPUT->render_from_template('mod_peercheck/view', ['content' => $content, 'reload' => $staff]);
echo $OUTPUT->footer();

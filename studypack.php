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
 * Study pack as a page for printing or as a PDF file.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_peercheck\event\studypack_viewed;
use mod_peercheck\local\activity;
use mod_peercheck\local\studypack;
use mod_peercheck\local\text;

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$pdf = optional_param('pdf', 0, PARAM_BOOL);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'peercheck');
$PAGE->set_url('/mod/peercheck/studypack.php', ['id' => $cm->id]);
require_login($course, false, $cm);
$activity = activity::from_cmid((int) $cm->id);
require_capability('mod/peercheck:view', $activity->context);
$pack = new studypack($activity, (int) $USER->id);
if (!$pack->is_available()) {
    throw new moodle_exception('error_locked', 'mod_peercheck', $activity->url());
}
studypack_viewed::create(['objectid' => $activity->id, 'context' => $activity->context])->trigger();

$top = function (?int $share) use ($activity): string {
    return $share && $share <= 50 && !$activity->is_k12() ? get_string('topshare', 'mod_peercheck', $share) : '';
};
$entries = array_map(fn(array $entry): array => [
    'alias' => $entry['submission']->aliasname,
    'headline' => $entry['submission']->headline,
    'content' => text::render((string) $entry['submission']->content, $activity->context),
    'pick' => $entry['pick'],
    'top' => $top($entry['top']),
    'reasons' => $entry['reasons'],
    'hasreasons' => (bool) $entry['reasons'],
], $pack->entries());
$data = [
    'title' => format_string($activity->record->name, true, ['escape' => false]),
    'course' => format_string($course->fullname, true, ['escape' => false]),
    'date' => userdate(activity::now(), get_string('strftimedate', 'langconfig')),
    'entries' => $entries,
    'hasentries' => (bool) $entries,
    'pdfurl' => (new \core\url('/mod/peercheck/studypack.php', ['id' => $cm->id, 'pdf' => 1]))->out(false),
];

if ($pdf) {
    require_once($CFG->libdir . '/pdflib.php');
    $html = $OUTPUT->render_from_template('mod_peercheck/studypack_pdf', $data);
    $document = new pdf();
    $document->SetTitle($data['title']);
    $document->SetAuthor('');
    $document->setPrintHeader(false);
    $document->SetMargins(18, 18, 18);
    $document->SetAutoPageBreak(true, 18);
    $document->SetFont(studypack::pdf_font($document, $html), '', 10);
    $document->AddPage();
    $document->writeHTML(studypack::printable($html));
    \core\session\manager::write_close();
    $document->Output(clean_filename($data['title'] . ' - ' . get_string('studypack', 'mod_peercheck')) . '.pdf', 'D');
    die;
}

$PAGE->set_title($data['title'] . ': ' . get_string('studypack', 'mod_peercheck'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->requires->js_call_amd('mod_peercheck/studypack', 'init');
$PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_peercheck/studypack', $data);
echo $OUTPUT->footer();

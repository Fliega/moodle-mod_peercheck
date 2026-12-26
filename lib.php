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
 * Callbacks of PeerCheck.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_peercheck\local\activity;
use mod_peercheck\local\calendar;
use mod_peercheck\local\grades;

/**
 * What the activity supports.
 *
 * @param string $feature
 * @return bool|string|null Null if it is unknown
 */
function peercheck_supports(string $feature): bool|string|null {
    return match ($feature) {
        FEATURE_GROUPS, FEATURE_GROUPINGS, FEATURE_MOD_INTRO, FEATURE_SHOW_DESCRIPTION, FEATURE_BACKUP_MOODLE2,
        FEATURE_COMPLETION_TRACKS_VIEWS, FEATURE_COMPLETION_HAS_RULES, FEATURE_GRADE_HAS_GRADE => true,
        FEATURE_GRADE_OUTCOMES => false,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_ASSESSMENT,
        default => null,
    };
}

/**
 * Adds an activity.
 *
 * @param \stdClass $data
 * @param \mod_peercheck_mod_form|null $mform
 * @return int Id
 */
function peercheck_add_instance(\stdClass $data, $mform = null): int {
    global $DB;
    $data->timemodified = \core\di::get(\core\clock::class)->time();
    $data->id = $DB->insert_record('peercheck', $data);
    peercheck_grade_item_update($data);
    calendar::refresh($data, (int) $data->coursemodule);
    return $data->id;
}

/**
 * Changes an activity. Results are calculated again, because dates and weights may be different.
 *
 * @param \stdClass $data
 * @param \mod_peercheck_mod_form|null $mform
 * @return bool
 */
function peercheck_update_instance(\stdClass $data, $mform = null): bool {
    global $DB;
    $data->id = $data->instance;
    $data->timemodified = \core\di::get(\core\clock::class)->time();
    $data->timecalculated = 0;
    $data->timefinalised = 0;
    $DB->update_record('peercheck', $data);
    peercheck_grade_item_update($data);
    calendar::refresh($data, (int) $data->coursemodule);
    return true;
}

/**
 * Deletes an activity with everything that belongs to it.
 *
 * @param int $id
 * @return bool
 */
function peercheck_delete_instance(int $id): bool {
    global $DB;
    $activity = $DB->get_record('peercheck', ['id' => $id]);
    if (!$activity) {
        return false;
    }
    activity::delete_user_data($id);
    $DB->delete_records('event', ['modulename' => 'peercheck', 'instance' => $id]);
    peercheck_grade_item_delete($activity);
    $DB->delete_records('peercheck', ['id' => $id]);
    return true;
}

/**
 * Data for the course page, for dates and for completion.
 *
 * @param \stdClass $coursemodule
 * @return \cached_cm_info|false
 */
function peercheck_get_coursemodule_info(\stdClass $coursemodule): \cached_cm_info|false {
    global $DB;
    $activity = $DB->get_record('peercheck', ['id' => $coursemodule->instance]);
    if (!$activity) {
        return false;
    }
    $info = new \cached_cm_info();
    $info->name = $activity->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('peercheck', $activity, $coursemodule->id, false);
    }
    foreach (['timeopen', 'timesubmitclose', 'timeclose'] as $field) {
        if ($activity->$field) {
            $info->customdata[$field] = (int) $activity->$field;
        }
    }
    if ((int) $coursemodule->completion === COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completionsubmitandreview'] = $activity->completionsubmitandreview;
    }
    return $info;
}

/**
 * Creates or changes the grade item, and stores grades.
 *
 * @param \stdClass $activity Row of the activity
 * @param array|string|null $grades Grades by user, or "reset"
 * @return int Result of the gradebook
 */
function peercheck_grade_item_update(\stdClass $activity, $grades = null): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    $item = ['itemname' => $activity->name, 'gradetype' => GRADE_TYPE_NONE];
    if (isset($activity->cmidnumber)) {
        $item['idnumber'] = $activity->cmidnumber;
    }
    $grade = (int) ($activity->grade ?? 0);
    if ($grade > 0) {
        $item = ['gradetype' => GRADE_TYPE_VALUE, 'grademax' => $grade, 'grademin' => 0] + $item;
    } else if ($grade < 0) {
        $item = ['gradetype' => GRADE_TYPE_SCALE, 'scaleid' => -$grade] + $item;
    }
    if ($grades === 'reset') {
        $item['reset'] = true;
        $grades = null;
    }
    return grade_update('mod/peercheck', $activity->course, 'mod', 'peercheck', $activity->id, 0, $grades, $item);
}

/**
 * Deletes the grade item.
 *
 * @param \stdClass $activity Row of the activity
 * @return int Result of the gradebook
 */
function peercheck_grade_item_delete(\stdClass $activity): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    return grade_update('mod/peercheck', $activity->course, 'mod', 'peercheck', $activity->id, 0, null, ['deleted' => 1]);
}

/**
 * Sends the grades of one person or of everybody to the gradebook.
 *
 * @param \stdClass $activity Row of the activity
 * @param int $userid 0 for everybody
 * @param bool $nullifnone Whether a person without a result gets an empty grade
 */
function peercheck_update_grades(\stdClass $activity, int $userid = 0, bool $nullifnone = true): void {
    $grades = grades::for_gradebook($activity, $userid);
    if (!$grades && $userid && $nullifnone) {
        $grades = [$userid => (object) ['userid' => $userid, 'rawgrade' => null]];
    }
    peercheck_grade_item_update($activity, $grades ?: null);
}

/**
 * Renews the calendar entries.
 *
 * @param int $courseid 0 for all courses
 * @param int|\stdClass|null $instance
 * @param \stdClass|null $cm
 * @return bool
 */
function peercheck_refresh_events(int $courseid = 0, $instance = null, $cm = null): bool {
    global $DB;
    $conditions = $courseid ? ['course' => $courseid] : [];
    if ($instance) {
        $conditions['id'] = is_object($instance) ? $instance->id : $instance;
    }
    foreach ($DB->get_records('peercheck', $conditions) as $activity) {
        $module = get_coursemodule_from_instance('peercheck', $activity->id, $activity->course);
        if ($module) {
            calendar::refresh($activity, (int) $module->id);
        }
    }
    return true;
}

/**
 * What a learner can do about an entry on the timeline.
 *
 * @param \calendar_event $event
 * @param \core_calendar\action_factory $factory
 * @param int $userid
 * @return \core_calendar\local\event\entities\action_interface|null
 */
function mod_peercheck_core_calendar_provide_event_action(
    \calendar_event $event,
    \core_calendar\action_factory $factory,
    int $userid = 0
): ?\core_calendar\local\event\entities\action_interface {
    return calendar::action($event, $factory, $userid);
}

/**
 * Link to the report in the menu of the activity.
 *
 * @param \settings_navigation $settings
 * @param \navigation_node $node
 */
function peercheck_extend_settings_navigation(\settings_navigation $settings, \navigation_node $node): void {
    $cm = $settings->get_page()->cm;
    if ($cm && has_capability('mod/peercheck:viewreport', $cm->context)) {
        $url = new \moodle_url('/mod/peercheck/report.php', ['id' => $cm->id]);
        $node->add(get_string('report', 'mod_peercheck'), $url, \navigation_node::TYPE_SETTING, null, 'mod_peercheck_report');
    }
}

/**
 * Current state of the page of the learner, for a change of state without loading the page again.
 *
 * @param array $args
 * @return string HTML
 */
function mod_peercheck_output_fragment_state(array $args): string {
    global $PAGE, $USER;
    $activity = peercheck_fragment_activity($args);
    require_capability('mod/peercheck:submit', $activity->context);
    return (new \mod_peercheck\output\page($activity, (int) $USER->id))->render($PAGE->get_renderer('core'));
}

/**
 * One page of the feed.
 *
 * @param array $args With sort and page
 * @return string HTML
 */
function mod_peercheck_output_fragment_feed(array $args): string {
    global $PAGE, $USER;
    $activity = peercheck_fragment_activity($args);
    if (!has_capability('mod/peercheck:viewreport', $activity->context)) {
        (new \mod_peercheck\local\progress($activity, (int) $USER->id))->require_insights();
    }
    $sort = clean_param($args['sort'] ?? '', PARAM_ALPHA);
    $data = (new \mod_peercheck\output\feed($activity, (int) $USER->id))->export($sort, clean_param($args['page'] ?? 0, PARAM_INT));
    return $PAGE->get_renderer('core')->render_from_template('mod_peercheck/feed', $data);
}

/**
 * One response in full.
 *
 * @param array $args With token
 * @return string HTML
 */
function mod_peercheck_output_fragment_response(array $args): string {
    global $PAGE, $USER;
    $activity = peercheck_fragment_activity($args);
    $feed = new \mod_peercheck\output\feed($activity, (int) $USER->id);
    $data = $feed->export_response(\mod_peercheck\local\alias::resolve($activity->id, clean_param($args['token'] ?? 0, PARAM_INT)));
    return $PAGE->get_renderer('core')->render_from_template('mod_peercheck/response', $data);
}

/**
 * Activity of a fragment. The web service of Moodle has checked the login and the access to the context.
 *
 * @param array $args
 * @return activity
 */
function peercheck_fragment_activity(array $args): activity {
    $context = $args['context'];
    if (!$context instanceof \core\context\module) {
        throw new \moodle_exception('invalidcontext');
    }
    require_capability('mod/peercheck:view', $context);
    return activity::from_cmid((int) $context->instanceid);
}

/**
 * Link to the study pack on the course page, once it can be opened.
 *
 * @param \cm_info $cm
 */
function peercheck_cm_info_view(\cm_info $cm): void {
    global $USER;
    // Before the end there is nothing to show, so most activities need no query.
    $close = (int) ($cm->customdata['timeclose'] ?? 0);
    if (!$close || $close > activity::now() || !$cm->uservisible || !isloggedin() || isguestuser()) {
        return;
    }
    if ((new \mod_peercheck\local\studypack(activity::from_cmid((int) $cm->id), (int) $USER->id))->is_available()) {
        $url = new \core\url('/mod/peercheck/studypack.php', ['id' => $cm->id]);
        $link = \core\output\html_writer::link($url, get_string('studypack', 'mod_peercheck'), ['class' => 'mpc-course-link']);
        $cm->set_after_link(' ' . $link);
    }
}

/**
 * Fields for the course reset.
 *
 * @param \MoodleQuickForm $mform
 */
function peercheck_reset_course_form_definition(\MoodleQuickForm $mform): void {
    $mform->addElement('header', 'peercheckheader', get_string('modulenameplural', 'mod_peercheck'));
    $mform->addElement('advcheckbox', 'reset_peercheck', get_string('resetresponses', 'mod_peercheck'));
}

/**
 * Defaults for the course reset.
 *
 * @param \stdClass $course
 * @return array
 */
function peercheck_reset_course_form_defaults(\stdClass $course): array {
    return ['reset_peercheck' => 1];
}

/**
 * Deletes the data of learners and moves the dates.
 *
 * @param \stdClass $data
 * @return array[] What was done
 */
function peercheck_reset_userdata(\stdClass $data): array {
    global $DB;
    $status = [];
    $component = get_string('modulenameplural', 'mod_peercheck');
    if (!empty($data->reset_peercheck)) {
        foreach ($DB->get_records('peercheck', ['course' => $data->courseid]) as $activity) {
            activity::delete_user_data((int) $activity->id);
            $DB->update_record('peercheck', [
                'id' => $activity->id,
                'reliability' => null,
                'timecalculated' => 0,
                'timefinalised' => 0,
            ]);
            if (empty($data->reset_gradebook_grades)) {
                peercheck_grade_item_update($activity, 'reset');
            }
        }
        $status[] = ['component' => $component, 'item' => get_string('resetresponses', 'mod_peercheck'), 'error' => false];
    }
    if (!empty($data->timeshift)) {
        $fields = ['timeopen', 'timesubmitclose', 'timeclose'];
        shift_course_mod_dates('peercheck', $fields, $data->timeshift, $data->courseid);
        $DB->set_field('peercheck', 'timefinalised', 0, ['course' => $data->courseid]);
        $status[] = ['component' => $component, 'item' => get_string('date'), 'error' => false];
    }
    return $status;
}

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

namespace mod_peercheck;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use mod_peercheck\local\recalculation;
use mod_peercheck\privacy\provider;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/base_testcase.php');
require_once($CFG->dirroot . '/mod/peercheck/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests for callbacks, web services, pages, privacy, backup and reset.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::peercheck_add_instance
 * @covers     ::peercheck_delete_instance
 * @covers     ::peercheck_reset_userdata
 * @covers     ::mod_peercheck_output_fragment_state
 * @covers     \mod_peercheck\privacy\provider
 * @covers     \mod_peercheck\external\base
 * @covers     \mod_peercheck\output\page
 * @covers     \mod_peercheck\output\feed
 * @covers     \mod_peercheck\output\overview
 * @covers     \mod_peercheck\table\learners
 * @covers     \mod_peercheck\table\votes
 * @covers     \mod_peercheck\local\calendar
 * @covers     \mod_peercheck\dates
 */
final class module_test extends base_testcase {
    /**
     * Calls a web service as the current user.
     *
     * @param string $name
     * @param array $args
     * @return array
     */
    private function call(string $name, array $args): array {
        global $PAGE;
        $_POST['sesskey'] = sesskey();
        $PAGE = new \moodle_page();
        return \core_external\external_api::call_external_function('mod_peercheck_' . $name, $args, true);
    }

    /**
     * Activity with responses, votes and an interaction of the first learner.
     *
     * @param array $settings
     * @return array The activity and the ids of the responses by user
     */
    private function filled(array $settings = []): array {
        $activity = $this->activity($settings + ['requiredpairs' => 2]);
        $ids = $this->responses($activity, 5);
        foreach (array_keys($ids) as $userid) {
            $this->vote($activity, $userid);
            $this->vote($activity, $userid);
        }
        $users = array_keys($ids);
        if (!$activity->is_k12()) {
            (new local\interactions($activity, $users[0]))->write($ids[$users[1]], 0, 'Why?');
            (new local\interactions($activity, $users[1]))->write($ids[$users[0]], 0, 'How?');
        }
        (new local\interactions($activity, $users[0]))->toggle_upvote($ids[$users[2]]);
        (new recalculation($activity))->run();
        return [$activity, $ids];
    }

    /**
     * Every state can be drawn for every role.
     */
    public function test_pages(): void {
        global $PAGE;
        [$activity, $ids] = $this->filled(['classmode' => 'k12', 'timelimit' => 600, 'revisiontime' => 180]);
        $PAGE->set_url('/mod/peercheck/view.php', ['id' => $activity->cm->id]);
        $this->setUser(array_key_first($ids));
        $html = mod_peercheck_output_fragment_state(['context' => $activity->context]);
        $this->assertStringNotContainsString('[[', $html);
        $this->assertStringNotContainsString(get_string('calibration', 'mod_peercheck'), $html, 'No own position in schools');
        $this->setUser($this->learner());
        $html = mod_peercheck_output_fragment_state(['context' => $activity->context]);
        $this->assertStringNotContainsString('mpc-headline', $html, 'The task starts with a button');

        $PAGE = new \moodle_page();
        [$activity, $ids] = $this->filled();
        $PAGE->set_url('/mod/peercheck/view.php', ['id' => $activity->cm->id]);
        $userid = array_key_first($ids);
        $this->setUser($userid);
        $html = mod_peercheck_output_fragment_state(['context' => $activity->context]);
        $this->assertStringContainsString(get_string('calibration', 'mod_peercheck'), $html);
        $this->assertStringNotContainsString('[[', $html);
        foreach (local\insights::SORTS as $sort) {
            $html = mod_peercheck_output_fragment_feed(['context' => $activity->context, 'sort' => $sort, 'page' => 0]);
            $this->assertStringNotContainsString('[[', $html);
        }
        $html = mod_peercheck_output_fragment_response(['context' => $activity->context, 'token' => $this->token(reset($ids))]);
        $this->assertStringContainsString('How?', $html);
        $newcomer = $this->learner();
        $this->setUser($newcomer);
        $html = mod_peercheck_output_fragment_state(['context' => $activity->context]);
        $this->assertStringContainsString('mpc-headline', $html);
        (new local\submissions($activity, $newcomer))->submit($this->draft(['content' => 'x <b onclick="a()">y</b>']));
        $html = mod_peercheck_output_fragment_state(['context' => $activity->context]);
        $pattern = '/(data-id|value)="(' . implode('|', $ids) . ')"/';
        $this->assertDoesNotMatchRegularExpression($pattern, $html, 'No ids of the database');
        $this->assertStringContainsString('mpc-chip', $html);
        $this->assertStringNotContainsString('onclick', str_replace('&lt;b onclick', '', $html));

        $data = (new output\overview($activity, $this->learner('teacher')))->export();
        $this->assertSame([12, 6, 10, 0], [$data['learners'], $data['responses'], $data['votes'], $data['flagged']]);
    }

    /**
     * Both tables of the report show everybody, and only the own groups to a tutor.
     */
    public function test_report(): void {
        global $DB, $PAGE;
        [$activity, $ids] = $this->filled();
        $PAGE->set_url('/mod/peercheck/report.php', ['id' => $activity->cm->id]);
        $this->setAdminUser();
        $DB->set_field('user', 'firstname', '<b>Ann</b>', ['id' => array_key_first($ids)]);
        $rows = function (string $class, local\pool $pool) use ($activity, $PAGE): int {
            $table = new $class($activity, $pool, 0, '');
            $table->define_baseurl($PAGE->url);
            ob_start();
            $table->out(50, false);
            $html = ob_get_clean();
            $this->assertStringNotContainsString('[[', $html);
            $this->assertStringNotContainsString('<b>Ann', $html);
            return count($table->rawdata ?? []);
        };
        $missing = $this->learner();
        $this->assertGreaterThan(0, $missing);
        $all = new local\pool($activity, (int) get_admin()->id);
        $this->assertSame(6, $rows(table\learners::class, $all));
        $this->assertSame(10, $rows(table\votes::class, $all));

        $this->separate_groups($activity);
        $activity = $this->reload($activity);
        $tutor = $this->learner('teacher');
        $this->assertSame(0, $rows(table\learners::class, new local\pool($activity, $tutor)), 'No group');
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group, $tutor);
        groups_add_member($group, array_key_first($ids));
        $this->assertSame(1, $rows(table\learners::class, new local\pool($activity, $tutor)));
        $this->assertSame(2, $rows(table\votes::class, new local\pool($activity, $tutor)));
    }

    /**
     * Web services check roles, and carry a whole way of a learner.
     */
    public function test_web_services(): void {
        global $DB;
        $activity = $this->activity(['requiredpairs' => 1]);
        $ids = $this->responses($activity, 3);
        $cmid = (int) $activity->cm->id;
        $this->setUser($this->learner());
        $response = ['cmid' => $cmid, 'headline' => 'With n<30', 'content' => 'Only p<0.05 counts here.', 'confidencepct' => 40];
        $this->assertFalse($this->call('start_response', ['cmid' => $cmid])['error']);
        $this->assertFalse($this->call('save_draft', $response)['error']);
        $this->assertFalse($this->call('submit_response', $response)['error']);
        $this->assertSame('With n<30', $DB->get_field('peercheck_submissions', 'headline', ['headline' => 'With n<30']));
        $upvote = ['cmid' => $cmid, 'token' => $this->token(reset($ids))];
        $this->assertSame('error_locked', $this->call('toggle_upvote', $upvote)['exception']->errorcode);
        $pair = (new local\comparisons($activity, (int) $GLOBALS['USER']->id))->current();
        $flag = $this->call('flag_response', ['cmid' => $cmid, 'token' => $this->token((int) $pair->a->id), 'reason' => 'Rude']);
        $this->assertFalse($flag['error'], 'A response of the open pair can be reported');
        $this->clock->bump(20);
        $vote = [
            'cmid' => $cmid,
            'comparisonid' => (int) $pair->id,
            'winner' => $this->token((int) $pair->a->id),
            'rationale' => 'It explains why the sample was too small, n<30, for this test.',
            'chip' => '',
        ];
        $this->assertFalse($this->call('submit_comparison', $vote)['error']);
        $this->assertSame(['upvoted' => true, 'count' => 1], $this->call('toggle_upvote', $upvote)['data']);
        $forbidden = ['moderate_response' => ['token' => $this->token(reset($ids)), 'action' => 'hide'], 'recalculate' => []];
        foreach ($forbidden as $name => $args) {
            $this->assertSame('nopermissions', $this->call($name, ['cmid' => $cmid] + $args)['exception']->errorcode);
        }
        $other = $this->activity();
        $this->setUser($this->learner('editingteacher'));
        $foreign = ['cmid' => (int) $other->cm->id, 'token' => $this->token(reset($ids)), 'action' => 'hide'];
        $this->assertSame('error_notfound', $this->call('moderate_response', $foreign)['exception']->errorcode);
        $this->assertFalse($this->call('moderate_response', ['cmid' => $cmid] + $foreign)['error']);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertTrue($this->call('start_response', ['cmid' => $cmid])['error']);
    }

    /**
     * Number that stands for a response in the browser.
     *
     * @param int $id
     * @return int
     */
    private function token(int $id): int {
        global $DB;
        return (int) $DB->get_field('peercheck_submissions', 'token', ['id' => $id], MUST_EXIST);
    }

    /**
     * An export does not draw a pair for somebody who is still comparing.
     */
    public function test_export_draws_no_pair(): void {
        global $DB;
        $activity = $this->activity();
        $userid = array_key_first($this->responses($activity, 4));
        $context = $activity->context;
        provider::export_user_data(new approved_contextlist(\core_user::get_user($userid), 'mod_peercheck', [$context->id]));
        $this->assertTrue(\core_privacy\local\request\writer::with_context($context)->has_any_data());
        $this->assertSame(0, $DB->count_records('peercheck_comparisons'));
    }

    /**
     * Every text of the privacy provider exists.
     */
    public function test_privacy_metadata(): void {
        $strings = get_string_manager();
        foreach (provider::get_metadata(new collection('mod_peercheck'))->get_collection() as $item) {
            foreach (array_merge([$item->get_summary()], array_values($item->get_privacy_fields() ?? [])) as $key) {
                $this->assertTrue($strings->string_exists($key, 'mod_peercheck'), $key);
            }
        }
    }

    /**
     * Export and deletion of one person. Votes stay, so that grades of others do not change.
     */
    public function test_privacy(): void {
        global $DB;
        [$activity, $ids] = $this->filled();
        [$one, $two] = array_keys($ids);
        $contexts = provider::get_contexts_for_userid($one)->get_contextids();
        $this->assertEquals([$activity->context->id], $contexts);
        $list = new approved_contextlist(\core_user::get_user($one), 'mod_peercheck', $contexts);
        provider::export_user_data($list);
        $data = writer::with_context($activity->context)->get_data([]);
        $this->assertSame('Response 0', $data->response->headline);
        $this->assertCount(2, $data->comparisons);
        $this->assertCount(2, $data->interactions);

        provider::delete_data_for_user($list);
        $this->assertFalse($DB->record_exists('peercheck_submissions', ['userid' => $one]));
        $this->assertFalse($DB->record_exists('peercheck_interactions', ['userid' => $one]));
        $this->assertFalse($DB->record_exists('peercheck_comparisons', ['reviewerid' => $one]));
        $this->assertSame(10, $DB->count_records('peercheck_comparisons'));
        $this->assertTrue((new local\progress($activity, $two))->is_unlocked());
        $votes = $DB->get_records('peercheck_comparisons', ['reviewerid' => 0]);
        $this->assertCount(2, $votes);
        $this->assertSame([''], array_values(array_unique(array_column($votes, 'rationale'))));
        (new recalculation($activity))->run();
        provider::delete_data_for_all_users_in_context($activity->context);
        $this->assertSame(0, $DB->count_records('peercheck_submissions') + $DB->count_records('peercheck_comparisons'));
    }

    /**
     * A copy of the course has the same results with new ids.
     */
    public function test_backup_and_restore(): void {
        global $CFG, $DB, $USER;
        [$activity, $ids] = $this->filled(['classmode' => 'k12', 'compareprompt' => 'A & B, p<0.05?']);
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $this->setAdminUser();
        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backup->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $backup->get_plan()->get_setting('users')->set_value(true);
        $id = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();
        $newid = \restore_dbops::create_new_course('Copy', 'copy', $this->course->category);
        $restore = new \restore_controller(
            $id,
            $newid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $this->assertTrue($restore->execute_precheck());
        $restore->execute_plan();
        $restore->destroy();

        $copy = $DB->get_record('peercheck', ['course' => $newid], '*', MUST_EXIST);
        $this->assertSame('A & B, p<0.05?', $copy->compareprompt);
        $read = fn(int $id): array =>
            $DB->get_records_menu('peercheck_submissions', ['peercheckid' => $id], 'aliasname', 'aliasname, elorating');
        $this->assertSame($read($activity->id), $read((int) $copy->id));
        $this->assertCount(5, $read((int) $copy->id));
        $new = $DB->get_fieldset('peercheck_submissions', 'id', ['peercheckid' => $copy->id]);
        $votes = $DB->get_records('peercheck_comparisons', ['peercheckid' => $copy->id]);
        $this->assertCount(10, $votes);
        foreach ($votes as $vote) {
            $this->assertContains($vote->winnerid, $new);
            $this->assertContains($vote->winnerid, [$vote->submissionaid, $vote->submissionbid]);
            $this->assertArrayHasKey($vote->reviewerid, $ids);
        }
    }

    /**
     * Deleting and resetting leave nothing behind.
     */
    public function test_delete_and_reset(): void {
        global $DB;
        [$activity] = $this->filled(['timeclose' => $this->clock->time() + 5000]);
        $this->assertTrue($DB->record_exists('event', ['modulename' => 'peercheck', 'eventtype' => 'close']));
        $close = (int) $activity->record->timeclose;
        peercheck_reset_userdata((object) ['courseid' => $this->course->id, 'reset_peercheck' => 1, 'timeshift' => 100]);
        $this->assertSame(0, $DB->count_records('peercheck_submissions') + $DB->count_records('peercheck_interactions'));
        $this->assertEquals($close + 100, $DB->get_field('peercheck', 'timeclose', ['id' => $activity->id]));
        $this->assertTrue(peercheck_delete_instance($activity->id));
        $this->assertFalse(peercheck_delete_instance($activity->id));
        $this->assertFalse($DB->record_exists('event', ['modulename' => 'peercheck']));
    }

    /**
     * Dates of the activity, and the entry on the timeline until the learner is done.
     */
    public function test_dates_and_timeline(): void {
        global $DB;
        $now = $this->clock->time();
        $dates = ['timeopen' => $now - 5, 'timesubmitclose' => $now + 50, 'timeclose' => $now + 90];
        $activity = $this->activity($dates + ['requiredpairs' => 1]);
        $ids = $this->responses($activity, 3);
        $userid = array_key_first($ids);
        $dates = \core\activity_dates::get_dates_for_module($activity->cm, $userid);
        $this->assertSame(['timeopen', 'timesubmitclose', 'timeclose'], array_column($dates, 'dataid'));
        $event = fn(string $type): \calendar_event =>
            new \calendar_event($DB->get_record('event', ['eventtype' => $type]));
        $factory = new \core_calendar\action_factory();
        $action = fn(string $type, int $userid) =>
            mod_peercheck_core_calendar_provide_event_action($event($type), $factory, $userid);
        $this->assertNull($action('due', $userid));
        $this->assertSame(get_string('action_compare', 'mod_peercheck'), $action('close', $userid)->get_name());
        $this->assertSame(get_string('action_write', 'mod_peercheck'), $action('due', $this->learner())->get_name());
        $this->assertNull($action('due', $this->learner('teacher')));
        $this->vote($activity, $userid);
        $this->assertNull($action('close', $userid));
    }
}

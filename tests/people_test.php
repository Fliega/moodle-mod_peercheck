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

use mod_peercheck\local\comparisons;
use mod_peercheck\local\progress;
use mod_peercheck\local\recalculation;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once(__DIR__ . '/base_testcase.php');
require_once($CFG->dirroot . '/mod/peercheck/lib.php');
require_once($CFG->libdir . '/completionlib.php');

/**
 * Tests for who sees what of whom, and for people and settings that change after the work has begun.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_peercheck\local\cohort
 * @covers     \mod_peercheck\local\comparisons
 * @covers     \mod_peercheck\local\grades
 * @covers     \mod_peercheck\local\pool
 * @covers     \mod_peercheck\local\progress
 * @covers     \mod_peercheck\local\recalculation
 * @covers     \mod_peercheck\output\feed
 * @covers     \mod_peercheck\output\page
 * @covers     \mod_peercheck\table\base
 * @covers     \mod_peercheck\table\votes
 */
final class people_test extends base_testcase {
    /**
     * Groups of the course with these members.
     *
     * @param int[][] $members User ids by group
     * @return \stdClass[]
     */
    private function create_groups(array $members): array {
        $groups = [];
        foreach ($members as $userids) {
            $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
            foreach ($userids as $userid) {
                groups_add_member($group, $userid);
            }
            $groups[] = $group;
        }
        return $groups;
    }

    /**
     * Compares until the learner has nothing left to do.
     *
     * @param local\activity $activity
     * @param int $userid
     */
    private function compare_all(local\activity $activity, int $userid): void {
        while ((new progress($activity, $userid))->state() === progress::COMPARING) {
            $this->vote($activity, $userid);
        }
    }

    /**
     * Part of the page as the current user gets it.
     *
     * @param string $name state, feed or response
     * @param local\activity $activity
     * @param array $args
     * @return string
     */
    private function fragment(string $name, local\activity $activity, array $args = []): string {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/peercheck/view.php', ['id' => $activity->cm->id]);
        return ('mod_peercheck_output_fragment_' . $name)(['context' => $activity->context] + $args);
    }

    /**
     * Rows of the report as somebody with access to everything sees them.
     *
     * @param string $class
     * @param local\activity $activity
     * @return string HTML
     */
    private function report(string $class, local\activity $activity): string {
        $this->setAdminUser();
        $table = new $class($activity, new local\pool($activity, (int) get_admin()->id), 0, '');
        $table->define_baseurl(new \core\url('/mod/peercheck/report.php', ['id' => $activity->cm->id]));
        ob_start();
        $table->out(50, false);
        return ob_get_clean();
    }

    /**
     * Nothing on the pages of a learner leads to a person: no name, no address, no number of an account or of a response.
     */
    public function test_learners_stay_anonymous(): void {
        global $DB;
        $activity = $this->activity(['requiredpairs' => 2, 'timeclose' => $this->clock->time() + 9000]);
        $ids = $this->responses($activity, 6);
        $users = array_keys($ids);
        $secrets = [];
        foreach ($users as $number => $userid) {
            $name = ['firstname' => "Firstname{$number}x", 'lastname' => "Lastname{$number}x", 'idnumber' => "Matric{$number}x"];
            $DB->update_record('user', ['id' => $userid] + $name);
            $secrets = array_merge($secrets, array_values($name), [\core_user::get_user($userid)->email]);
        }
        [$reader, $author, $critic] = $users;
        foreach (array_slice($users, 1) as $userid) {
            $this->compare_all($activity, $userid);
        }
        (new local\interactions($activity, $critic))->write($ids[$author], 0, 'How large was the sample?');
        (new local\interactions($activity, $author))->write($ids[$author], $this->question(), '450 people.');
        (new local\interactions($activity, $critic))->flag($ids[$author], 'Names a person');
        (new recalculation($activity))->run();

        $token = (int) $DB->get_field('peercheck_submissions', 'token', ['id' => $ids[$author]]);
        $this->setUser($reader);
        $pages = ['comparing' => $this->fragment('state', $activity)];
        $this->assertStringContainsString('data-comparison', $pages['comparing']);
        $this->compare_all($activity, $reader);
        $pages['results'] = $this->fragment('state', $activity);
        $pages['feed'] = $this->fragment('feed', $activity, ['sort' => 'discussed', 'page' => 0]);
        $pages['response'] = $this->fragment('response', $activity, ['token' => $token]);
        $this->assertStringContainsString('450 people.', $pages['response']);
        $this->assertStringNotContainsString('Names a person', $pages['response'], 'Reports are for teachers');
        foreach ($pages as $page => $html) {
            foreach ($secrets as $secret) {
                $this->assertStringNotContainsString($secret, $html, $page);
            }
            preg_match_all('/\d+/', $html, $numbers);
            $this->assertSame([], array_values(array_intersect($users, $numbers[0])), "Accounts: $page");
            preg_match_all('/(?:data-[\w-]+|value|href|id)="[^"]*?(\d+)"/', $html, $numbers);
            $this->assertSame([], array_values(array_intersect($ids, $numbers[1])), "Responses: $page");
        }
    }

    /**
     * The only question in the activity.
     *
     * @return int
     */
    private function question(): int {
        global $DB;
        return (int) $DB->get_field('peercheck_interactions', 'id', ['type' => local\interactions::QUESTION], MUST_EXIST);
    }

    /**
     * The log of a vote names the one who votes, and not whose work it was about.
     */
    public function test_log_of_a_vote(): void {
        $activity = $this->activity();
        $userid = array_key_first($this->responses($activity, 3));
        $sink = $this->redirectEvents();
        $this->vote($activity, $userid);
        $events = array_filter($sink->get_events(), fn($event): bool => $event instanceof event\comparison_submitted);
        $event = reset($events);
        $this->assertSame($userid, (int) $event->userid);
        $this->assertNull($event->relateduserid);
        $this->assertEmpty($event->other);
    }

    /**
     * A whole course compares in overlapping groups. Everybody gets work of the own groups only, never the own, a draft or a
     * hidden one, and never the same pair twice.
     */
    public function test_who_gets_whose_work(): void {
        global $DB;
        $activity = $this->activity(['requiredpairs' => 4, 'groupmode' => SEPARATEGROUPS]);
        $ids = $this->responses($activity, 12);
        $users = array_keys($ids);
        // The sixth learner is in both groups, the last one in none.
        $members = [array_slice($users, 0, 6), array_slice($users, 5, 6)];
        $this->create_groups($members);
        $DB->set_field('peercheck_submissions', 'hidden', 1, ['id' => $ids[$users[1]]]);
        $DB->set_field('peercheck_submissions', 'submitted', 0, ['id' => $ids[$users[7]]]);
        foreach ($users as $userid) {
            $this->compare_all($activity, $userid);
        }
        $pairs = [];
        $authors = array_flip($ids);
        foreach ($DB->get_records('peercheck_comparisons') as $row) {
            $pair = [(int) $row->submissionaid, (int) $row->submissionbid];
            $pairs[$row->reviewerid][] = min($pair) . '-' . max($pair);
            foreach ($pair as $id) {
                $this->assertNotContains($id, [$ids[$users[1]], $ids[$users[7]], $ids[$row->reviewerid]]);
                $shared = array_filter($members, fn(array $group): bool =>
                    in_array((int) $row->reviewerid, $group) && in_array($authors[$id], $group));
                $this->assertNotEmpty($shared, 'Work of another group');
            }
        }
        foreach ($pairs as $list) {
            $this->assertSame($list, array_unique($list));
        }
        $this->assertCount(4, $pairs[$users[0]]);
        $this->assertArrayNotHasKey($users[7], $pairs, 'Has not handed in anything');
        $this->assertArrayNotHasKey($users[11], $pairs, 'In no group');
    }

    /**
     * Somebody who moves to another group keeps the votes, and the open pair of the old group is replaced.
     */
    public function test_learner_changes_group(): void {
        $activity = $this->activity(['requiredpairs' => 3, 'groupmode' => SEPARATEGROUPS]);
        $ids = $this->responses($activity, 8);
        $users = array_keys($ids);
        [$old, $new] = $this->create_groups([array_slice($users, 0, 4), array_slice($users, 4)]);
        $mover = $users[0];
        $this->vote($activity, $mover);
        $pair = (new comparisons($activity, $mover))->current();
        groups_remove_member($old, $mover);
        groups_add_member($new, $mover);
        $this->clock->bump(20);
        try {
            $reason = 'It names three sources and explains what they have in common.';
            (new comparisons($activity, $mover))->decide((int) $pair->id, (int) $pair->submissionaid, $reason, '');
            $this->fail('The pair belongs to the old group');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_pairgone', $e->errorcode);
        }
        $next = (new comparisons($activity, $mover))->current();
        $allowed = array_values(array_intersect_key($ids, array_flip(array_slice($users, 4))));
        $this->assertContains((int) $next->submissionaid, $allowed);
        $this->assertContains((int) $next->submissionbid, $allowed);
        $this->assertSame(1, (new progress($activity, $mover))->decided);
    }

    /**
     * Who comes after the due date reads that it is over and gets nothing to see. A later due date lets the same person in.
     */
    public function test_late_learner_and_extension(): void {
        global $DB;
        $due = $this->clock->time() + 100;
        $activity = $this->activity(['timesubmitclose' => $due, 'timeclose' => $due + 1000, 'requiredpairs' => 1]);
        $ids = $this->responses($activity, 3);
        $this->clock->bump(200);
        $late = $this->learner();
        $submissions = new local\submissions($activity, $late);
        $this->assertSame(progress::MISSED, (new progress($activity, $late))->state());
        foreach (['save_draft', 'submit'] as $method) {
            try {
                $submissions->$method($this->draft());
                $this->fail($method);
            } catch (\moodle_exception $e) {
                $this->assertSame('error_closed', $e->errorcode);
            }
        }
        $this->assertFalse($DB->record_exists('peercheck_submissions', ['userid' => $late]));
        $this->setUser($late);
        try {
            $this->fragment('feed', $activity);
            $this->fail('Nothing handed in');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_locked', $e->errorcode);
        }

        $DB->set_field('peercheck', 'timesubmitclose', $due + 500, ['id' => $activity->id]);
        $activity = $this->reload($activity);
        $this->assertSame(progress::DRAFTING, (new progress($activity, $late))->state());
        (new local\submissions($activity, $late))->submit($this->draft());
        $this->vote($activity, $late);
        $this->assertSame(progress::INSIGHTS, (new progress($activity, $late))->state());
    }

    /**
     * When a teacher asks for fewer pairs, learners who have enough now complete the activity without another vote.
     */
    public function test_fewer_pairs_complete_the_activity(): void {
        $activity = $this->activity([
            'requiredpairs' => 3,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmitandreview' => 1,
        ]);
        [$two, $one, $none] = array_keys($this->responses($activity, 6));
        $this->vote($activity, $two);
        $this->vote($activity, $two);
        $this->vote($activity, $one);
        $state = function (int $userid) use ($activity): int {
            \cache::make('core', 'completion')->purge();
            return (int) (new \completion_info($this->course))->get_data($activity->cm, false, $userid)->completionstate;
        };
        $this->setAdminUser();
        peercheck_update_instance((object) (['instance' => $activity->id, 'coursemodule' => $activity->cm->id,
            'requiredpairs' => 2] + (array) $activity->record));
        $this->assertSame(progress::INSIGHTS, (new progress($this->reload($activity), $two))->state());
        ob_start();
        (new task\recalculate())->execute();
        ob_end_clean();
        $expected = [COMPLETION_COMPLETE, COMPLETION_INCOMPLETE, COMPLETION_INCOMPLETE];
        $this->assertSame($expected, array_map($state, [$two, $one, $none]));
    }

    /**
     * A teacher changes the mode while learners write, compare and read. All pages go on, and schools see no positions.
     */
    public function test_other_mode_after_the_start(): void {
        global $DB;
        $activity = $this->activity(['requiredpairs' => 1]);
        $ids = $this->responses($activity, 7);
        $users = array_keys($ids);
        foreach (array_slice($users, 1) as $userid) {
            $this->vote($activity, $userid);
        }
        $writer = $this->learner();
        (new local\submissions($activity, $writer))->save_draft($this->draft());
        $pair = (new comparisons($activity, $users[0]))->current();
        $DB->update_record('peercheck', ['id' => $activity->id, 'classmode' => 'k12', 'timelimit' => 600, 'revisiontime' => 180]);
        $activity = $this->reload($activity);
        (new recalculation($activity))->run();
        $this->setUser($writer);
        $this->assertStringContainsString('Three studies with 450 people', $this->fragment('state', $activity), 'The draft stays');
        $this->setUser($users[0]);
        $this->assertStringContainsString('data-chip="evidence"', $this->fragment('state', $activity));
        $this->clock->bump(20);
        (new comparisons($activity, $users[0]))->decide((int) $pair->id, (int) $pair->submissionaid, '', 'evidence');
        $html = $this->fragment('state', $activity);
        $this->assertStringContainsString(get_string('exemplars_k12', 'mod_peercheck'), $html);
        $this->assertStringNotContainsString(get_string('calibration', 'mod_peercheck'), $html);
        $DB->set_field('peercheck', 'classmode', 'highered', ['id' => $activity->id]);
        $html = $this->fragment('state', $this->reload($activity));
        $this->assertStringContainsString(get_string('calibration', 'mod_peercheck'), $html);
    }

    /**
     * Separate groups that come later take away what belongs to other groups, also for those who have read it before.
     */
    public function test_separate_groups_after_the_start(): void {
        $activity = $this->activity(['requiredpairs' => 1]);
        $ids = $this->responses($activity, 6);
        $users = array_keys($ids);
        foreach ($users as $userid) {
            $this->vote($activity, $userid);
        }
        $this->create_groups([array_slice($users, 0, 3)]);
        $this->separate_groups($activity);
        $activity = $this->reload($activity);
        (new recalculation($activity))->run();
        $insights = new local\insights($activity, $users[0]);
        $this->assertEqualsCanonicalizing(array_slice($ids, 0, 3), array_map('intval', array_keys($insights->feed('top', 0)[0])));
        try {
            $insights->readable($ids[$users[4]]);
            $this->fail('Response of another group');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_notfound', $e->errorcode);
        }
        $this->assertSame([], (new local\insights($activity, $users[5]))->feed('top', 0)[0], 'In no group');
    }

    /**
     * The end comes while the page is open: nothing can be sent any more, but a revision that runs can be finished.
     */
    public function test_end_while_the_page_is_open(): void {
        $close = $this->clock->time() + 300;
        $activity = $this->activity(['classmode' => 'k12', 'requiredpairs' => 1, 'revisiontime' => 180, 'timeclose' => $close]);
        $ids = $this->responses($activity, 4);
        [$reviser, $voter] = array_keys($ids);
        $this->vote($activity, $reviser);
        $pair = (new comparisons($activity, $voter))->current();
        $this->clock->set_to($close - 60);
        $submissions = new local\submissions($activity, $reviser);
        $submissions->start_revision();
        $this->clock->set_to($close + 10);
        $refused = [
            'vote' => fn() => (new comparisons($activity, $voter))
                ->decide((int) $pair->id, (int) $pair->submissionaid, '', 'clear'),
            'upvote' => fn() => (new local\interactions($activity, $reviser))->toggle_upvote($ids[$voter]),
            'flag' => fn() => (new local\interactions($activity, $reviser))->flag($ids[$voter], ''),
            'draft' => fn() => (new local\submissions($activity, $this->learner()))->save_draft($this->draft()),
        ];
        foreach ($refused as $name => $action) {
            try {
                $action();
                $this->fail($name);
            } catch (\moodle_exception $e) {
                $this->assertSame('error_closed', $e->errorcode, $name);
            }
        }
        $submissions->save_revision('Plants make sugar from light, air and water.');
        $this->clock->set_to($close + 400);
        $this->expectExceptionMessage(get_string('error_norevision', 'mod_peercheck'));
        $submissions->save_revision('Too late for this one.');
    }

    /**
     * A deleted account leaves its votes and its response. Its name is gone from the report, and neither grade nor completion
     * come back with the next calculation.
     */
    public function test_deleted_account(): void {
        global $DB;
        $activity = $this->activity([
            'requiredpairs' => 1,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmitandreview' => 1,
        ]);
        $ids = $this->responses($activity, 5);
        $users = array_keys($ids);
        foreach ($users as $userid) {
            $this->vote($activity, $userid);
        }
        (new recalculation($activity))->run();
        $gone = $users[0];
        $DB->set_field('user', 'lastname', 'Brindlewood', ['id' => $gone]);
        $item = \grade_item::fetch(['itemmodule' => 'peercheck', 'iteminstance' => $activity->id]);
        $this->assertTrue($DB->record_exists('grade_grades', ['itemid' => $item->id, 'userid' => $gone]));
        $this->assertStringContainsString('Brindlewood', $this->report(table\votes::class, $activity));
        delete_user(\core_user::get_user($gone));
        $DB->delete_records('course_modules_completion', ['userid' => $gone]);

        (new recalculation($activity))->run();
        $this->assertFalse($DB->record_exists('grade_grades', ['itemid' => $item->id, 'userid' => $gone]));
        $this->assertFalse($DB->record_exists('course_modules_completion', ['userid' => $gone]));
        $this->assertTrue($DB->record_exists('grade_grades', ['itemid' => $item->id, 'userid' => $users[1]]));
        $html = $this->report(table\votes::class, $activity);
        $this->assertStringNotContainsString('Brindlewood', $html);
        $this->assertStringContainsString(get_string('deletedaccount', 'mod_peercheck'), $html);
        $this->assertSame(5, $DB->count_records('peercheck_comparisons'));
    }

    /**
     * Learners who have left the course stay in the report with their work, and others can still read it.
     */
    public function test_learner_leaves_the_course(): void {
        $activity = $this->activity(['requiredpairs' => 1]);
        $ids = $this->responses($activity, 4);
        [$leaver, $reader] = array_keys($ids);
        $this->vote($activity, $leaver);
        $this->vote($activity, $reader);
        $enrol = enrol_get_plugin('manual');
        $instances = enrol_get_instances($this->course->id, true);
        $enrol->unenrol_user(reset($instances), $leaver);
        (new recalculation($activity))->run();
        $this->assertNotNull((new local\insights($activity, $reader))->readable($ids[$leaver]));
        $name = s(fullname(\core_user::get_user($leaver)));
        $this->assertStringContainsString($name, $this->report(table\learners::class, $activity));
        $this->setAdminUser();
        $overview = (new output\overview($activity, (int) get_admin()->id))->export();
        $this->assertSame([3, 4, 100], [$overview['learners'], $overview['responses'], $overview['percent']]);
    }

    /**
     * Somebody who has pasted a text at once has written for 0 seconds. The report used to say "now".
     */
    public function test_report_without_writing_time(): void {
        $activity = $this->activity();
        $this->responses($activity, 1);
        $html = $this->report(table\learners::class, $activity);
        $this->assertStringContainsString('0 ' . get_string('secs'), $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*' . get_string('now') . '\s*</', $html);
    }

    /**
     * A name in several languages gives a readable name of the file.
     */
    public function test_file_name(): void {
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);
        $name = '<span lang="en" class="multilang">Sleep & memory</span><span lang="de" class="multilang">Schlaf</span>';
        $activity = $this->activity(['name' => $name]);
        $table = new table\votes($activity, new local\pool($activity, (int) get_admin()->id), 0, '');
        $filename = (new \ReflectionProperty($table, 'filename'))->getValue($table);
        $this->assertSame('Sleep  memory', $filename);
    }

    /**
     * A grade that stays hidden until a date holds back the results, the own response, the feed and the study pack.
     */
    public function test_grade_hidden_until_a_date(): void {
        global $DB;
        $activity = $this->activity(['requiredpairs' => 1]);
        $ids = $this->responses($activity, 5);
        $userid = array_key_first($ids);
        foreach (array_keys($ids) as $one) {
            $this->vote($activity, $one);
        }
        (new recalculation($activity))->run();
        $item = \grade_item::fetch(['itemmodule' => 'peercheck', 'iteminstance' => $activity->id]);
        // The gradebook asks the real clock.
        $item->set_hidden(time() + DAYSECS);
        $this->setUser($userid);
        $html = $this->fragment('state', $activity);
        $this->assertStringContainsString(get_string('notice_held', 'mod_peercheck'), $html);
        $token = (int) $DB->get_field('peercheck_submissions', 'token', ['id' => $ids[$userid]]);
        foreach (['feed' => [], 'response' => ['token' => $token]] as $name => $args) {
            try {
                $this->fragment($name, $activity, $args);
                $this->fail($name);
            } catch (\moodle_exception $e) {
                $this->assertSame('error_locked', $e->errorcode);
            }
        }
        $this->assertFalse((new local\studypack($activity, $userid))->is_available());
        $item->set_hidden(time() - 10);
        $this->assertStringNotContainsString(get_string('notice_held', 'mod_peercheck'), $this->fragment('state', $activity));
    }
}

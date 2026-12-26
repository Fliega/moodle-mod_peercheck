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
use mod_peercheck\local\submissions;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/base_testcase.php');

/**
 * Tests for writing, comparing and the states in between.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_peercheck\local\submissions
 * @covers     \mod_peercheck\local\comparisons
 * @covers     \mod_peercheck\local\progress
 * @covers     \mod_peercheck\local\pool
 * @covers     \mod_peercheck\local\alias
 * @covers     \mod_peercheck\local\activity
 */
final class flow_test extends base_testcase {
    /**
     * Expects an error with a certain code.
     *
     * @param string $code
     * @param callable $action
     */
    private function assert_refused(string $code, callable $action): void {
        try {
            $action();
        } catch (\moodle_exception $e) {
            $this->assertSame($code, $e->errorcode);
            return;
        }
        $this->fail("Expected $code");
    }

    /**
     * A learner writes, compares and reads the results.
     */
    public function test_whole_way(): void {
        global $DB;
        $activity = $this->activity(['requiredpairs' => 2]);
        $this->responses($activity, 4);
        $userid = $this->learner();
        $submissions = new submissions($activity, $userid);
        $state = fn(): string => (new progress($activity, $userid))->state();
        $this->assertSame(progress::DRAFTING, $state());

        $submissions->save_draft($this->draft(['headline' => 'First idea', 'draftseconds' => 500]));
        $row = $DB->get_record('peercheck_submissions', ['userid' => $userid], '*', MUST_EXIST);
        $this->assertEquals(0, $row->submitted);
        $this->assertEquals(0, $row->draftseconds, 'Not more than the time since the start');
        $this->clock->bump(100);
        $submissions->submit($this->draft());
        $row = $DB->get_record('peercheck_submissions', ['userid' => $userid], '*', MUST_EXIST);
        $this->assertSame('Sleep improves memory', $row->headline);
        $this->assertEquals(30, $row->draftseconds);
        $this->assertEquals(70, $row->confidencepct);
        $this->assertSame(progress::COMPARING, $state());
        $this->assert_refused('error_submitted', fn() => $submissions->submit($this->draft()));

        $this->vote($activity, $userid);
        $this->assertSame(progress::COMPARING, $state());
        $this->vote($activity, $userid);
        $this->assertSame(progress::INSIGHTS, $state());
        $pairs = $DB->get_records('peercheck_comparisons', ['reviewerid' => $userid]);
        foreach ($pairs as $pair) {
            $this->assertNotEquals($row->id, $pair->submissionaid);
            $this->assertNotEquals($row->id, $pair->submissionbid);
            $this->assertGreaterThanOrEqual(20, $pair->dwellseconds);
        }
        // The first two pairs cover four different responses.
        $ids = array_merge(array_column($pairs, 'submissionaid'), array_column($pairs, 'submissionbid'));
        $this->assertCount(4, array_unique($ids));
    }

    /**
     * Incomplete responses are refused.
     */
    public function test_response_rules(): void {
        $activity = $this->activity(['minwords' => 5, 'maxwords' => 10]);
        $submissions = new submissions($activity, $this->learner());
        $this->assert_refused('error_headline', fn() => $submissions->submit($this->draft(['headline' => ' '])));
        $this->assert_refused('error_minwords', fn() => $submissions->submit($this->draft(['content' => 'Too short'])));
        $long = str_repeat('word ', 11);
        $this->assert_refused('error_maxwordscount', fn() => $submissions->submit($this->draft(['content' => $long])));
        $this->assert_refused('error_confidence', fn() => $submissions->submit($this->draft(['confidencepct' => null])));
        $huge = $this->draft(['content' => str_repeat('a', 20001)]);
        $this->assert_refused('error_toolong', fn() => $submissions->save_draft($huge));
    }

    /**
     * Dates decide what is possible.
     */
    public function test_dates(): void {
        $now = $this->clock->time();
        $activity = $this->activity(['timeopen' => $now + 100, 'timesubmitclose' => $now + 200, 'timeclose' => $now + 300]);
        $userid = $this->learner();
        $submissions = new submissions($activity, $userid);
        $state = fn(): string => (new progress($activity, $userid))->state();
        $this->assertSame(progress::NOTOPEN, $state());
        $this->assert_refused('error_closed', fn() => $submissions->submit($this->draft()));
        $this->clock->bump(150);
        $this->assertSame(progress::DRAFTING, $state());
        $submissions->submit($this->draft());
        $this->assertSame(progress::WAITING, $state());
        $this->responses($activity, 2);
        $this->clock->bump(60);
        $this->assertSame(progress::MISSED, (new progress($activity, $this->learner()))->state());
        // Two other responses make one pair, and nobody can add another one.
        $this->assertSame(1, (new progress($activity, $userid))->required());
        $this->assertSame(progress::COMPARING, $state());
        $this->vote($activity, $userid);
        $this->assertSame(progress::INSIGHTS, $state());
        $this->clock->bump(200);
        $this->assertSame(progress::INSIGHTS, $state());
    }

    /**
     * A vote needs time, a choice, a reason, and the pair the server has drawn.
     */
    public function test_vote_rules(): void {
        $activity = $this->activity();
        $ids = $this->responses($activity, 5);
        $userid = array_key_first($ids);
        $comparisons = new comparisons($activity, $userid);
        $pair = $comparisons->current();
        $this->assertEquals($pair->id, $comparisons->current()->id, 'The same pair until it is decided');
        $id = (int) $pair->id;
        $winner = (int) $pair->submissionbid;
        $reason = 'It compares two methods and explains the difference in detail.';
        $this->assert_refused('error_dwell', fn() => $comparisons->decide($id, $winner, $reason, ''));
        $this->clock->bump(15);
        $this->assert_refused('error_rationale', fn() => $comparisons->decide($id, $winner, 'Better', ''));
        $this->assert_refused('error_rationale', fn() => $comparisons->decide($id, $winner, str_repeat('!', 60), ''));
        $this->assert_refused('error_nochoice', fn() => $comparisons->decide($id, $ids[$userid], $reason, ''));
        $this->assert_refused('error_pairgone', fn() => $comparisons->decide($id + 1, $winner, $reason, ''));
        $comparisons->decide($id, $winner, $reason, '');
        $this->assert_refused('error_pairgone', fn() => $comparisons->decide($id, $winner, $reason, ''));

        $next = $comparisons->current();
        $this->clock->bump(15);
        $copy = 'It compares two methods, and explains the difference in detail!';
        $this->assert_refused('error_similar', fn() => $comparisons->decide((int) $next->id, (int) $next->a->id, $copy, ''));
    }

    /**
     * A vote moves both ratings by the same amount.
     */
    public function test_vote_moves_ratings(): void {
        global $DB;
        $activity = $this->activity();
        $userid = array_key_first($this->responses($activity, 3));
        $pair = (new comparisons($activity, $userid))->current();
        $this->vote($activity, $userid, (int) $pair->submissionaid);
        $winner = $DB->get_record('peercheck_submissions', ['id' => $pair->submissionaid]);
        $loser = $DB->get_record('peercheck_submissions', ['id' => $pair->submissionbid]);
        $this->assertEquals([1516, 1, 1], [$winner->elorating, $winner->comparisoncount, $winner->wincount]);
        $this->assertEquals([1484, 1, 0], [$loser->elorating, $loser->comparisoncount, $loser->wincount]);
    }

    /**
     * A pair with a hidden response is replaced.
     */
    public function test_hidden_response_leaves_the_pair(): void {
        global $DB;
        $activity = $this->activity();
        $userid = array_key_first($this->responses($activity, 4));
        $comparisons = new comparisons($activity, $userid);
        $pair = $comparisons->current();
        $DB->set_field('peercheck_submissions', 'hidden', 1, ['id' => $pair->submissionaid]);
        $next = $comparisons->current();
        $this->assertNotEquals($pair->id, $next->id);
        $this->assertNotContains($pair->submissionaid, [$next->submissionaid, $next->submissionbid]);
    }

    /**
     * Responses with few comparisons come first, and no pair comes twice.
     */
    public function test_choose(): void {
        $row = fn(int $id, int $count, float $rating = 1500): \stdClass =>
            (object) ['id' => $id, 'comparisoncount' => $count, 'elorating' => $rating];
        $pair = comparisons::choose([$row(1, 9), $row(2, 0), $row(3, 0), $row(4, 9)], [], []);
        sort($pair);
        $this->assertSame([2, 3], $pair);
        $pair = comparisons::choose([$row(1, 0), $row(2, 1, 1500), $row(3, 1, 1700)], [], ['1-2' => true]);
        $this->assertSame([1, 3], $pair);
        $this->assertNull(comparisons::choose([$row(1, 0), $row(2, 0)], [], ['1-2' => true]));
        $this->assertNull(comparisons::choose([$row(1, 0)], [], []));
    }

    /**
     * In separate groups learners meet only responses of their groups. Without a group they meet nobody.
     */
    public function test_separate_groups(): void {
        $activity = $this->activity(['groupmode' => SEPARATEGROUPS]);
        $ids = $this->responses($activity, 6);
        $users = array_keys($ids);
        [$one, $two] = [$this->getDataGenerator()->create_group(['courseid' => $this->course->id]),
            $this->getDataGenerator()->create_group(['courseid' => $this->course->id])];
        foreach ($users as $i => $userid) {
            if ($i < 5) {
                groups_add_member($i < 3 ? $one : $two, $userid);
            }
        }
        $pair = (new comparisons($activity, $users[0]))->current();
        $this->assertEqualsCanonicalizing([$ids[$users[1]], $ids[$users[2]]], [$pair->submissionaid, $pair->submissionbid]);
        $this->assertNull((new comparisons($activity, $users[3]))->current(), 'Only one other response');
        $this->assertNull((new comparisons($activity, $users[5]))->current(), 'No group');
        $this->assertSame(progress::WAITING, (new progress($activity, $users[5]))->state());

        $everything = $this->getDataGenerator()->create_role();
        assign_capability('moodle/site:accessallgroups', CAP_ALLOW, $everything, $activity->context);
        role_assign($everything, $users[5], $activity->context);
        $this->assertSame(5, (new progress($activity, $users[5]))->pool->count_others());
    }

    /**
     * Schools: sentence starters instead of long reasons, blocked words, a time limit and a revision.
     */
    public function test_k12(): void {
        global $DB;
        set_config('blockedwords', 'darn', 'mod_peercheck');
        $settings = ['classmode' => 'k12', 'timelimit' => 600, 'revisiontime' => 180, 'requiredpairs' => 1, 'minwords' => 2];
        $activity = $this->activity($settings);
        $this->responses($activity, 3);
        $userid = $this->learner();
        $submissions = new submissions($activity, $userid);
        $this->assertSame(progress::START, (new progress($activity, $userid))->state());
        $submissions->start();
        $this->assertSame(progress::DRAFTING, (new progress($activity, $userid))->state());
        $this->clock->bump(700);
        $rude = $this->draft(['content' => 'Oh darn it']);
        $this->assert_refused('error_blockedword', fn() => $submissions->submit($rude));
        $submissions->submit($this->draft(['confidencepct' => null]));
        $row = $DB->get_record('peercheck_submissions', ['userid' => $userid]);
        $this->assertEquals(1, $row->overtime);

        $comparisons = new comparisons($activity, $userid);
        $pair = $comparisons->current();
        $this->clock->bump(15);
        $this->assert_refused('error_chip', fn() => $comparisons->decide((int) $pair->id, (int) $pair->a->id, '', 'nonsense'));
        $comparisons->decide((int) $pair->id, (int) $pair->a->id, '', 'example');

        $this->assert_refused('error_norevision', fn() => $submissions->save_revision('A better answer'));
        $submissions->start_revision();
        $this->clock->bump(100);
        $submissions->save_revision('A better answer');
        $this->clock->bump(100);
        $this->assert_refused('error_norevision', fn() => $submissions->save_revision('Too late now'));
        $submissions->start_revision();
        $row = $DB->get_record('peercheck_submissions', ['userid' => $userid]);
        $this->assertSame('A better answer', $row->revisedcontent);
        $this->assertStringContainsString('Three studies', $row->content);
        $this->assertSame(0, submissions::revision_left($row, $activity), 'It starts only once');
    }

    /**
     * Pseudonyms differ within an activity.
     */
    public function test_aliases_are_unique(): void {
        global $DB;
        $activity = $this->activity();
        for ($i = 0; $i < 60; $i++) {
            $this->generator->create_submission(['peercheckid' => $activity->id, 'userid' => 1000 + $i]);
        }
        $this->assertCount(60, array_unique($DB->get_fieldset('peercheck_submissions', 'aliasname')));
    }
}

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

use mod_peercheck\local\cohort;
use mod_peercheck\local\grades;
use mod_peercheck\local\insights;
use mod_peercheck\local\interactions;
use mod_peercheck\local\moderation;
use mod_peercheck\local\pool;
use mod_peercheck\local\progress;
use mod_peercheck\local\recalculation;
use mod_peercheck\local\studypack;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/base_testcase.php');

/**
 * Tests for ratings, grades, completion, feed, study pack and moderation.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_peercheck\local\recalculation
 * @covers     \mod_peercheck\local\cohort
 * @covers     \mod_peercheck\local\grades
 * @covers     \mod_peercheck\local\completion
 * @covers     \mod_peercheck\local\insights
 * @covers     \mod_peercheck\local\interactions
 * @covers     \mod_peercheck\local\moderation
 * @covers     \mod_peercheck\local\studypack
 * @covers     \mod_peercheck\task\recalculate
 * @covers     \mod_peercheck\completion\custom_completion
 */
final class results_test extends base_testcase {
    /**
     * Activity in which all learners prefer earlier responses, one pair each round.
     *
     * @param array $settings
     * @param int $number Learners
     * @return array The activity and the ids of the responses by user, best first
     */
    private function ranked(array $settings = [], int $number = 6): array {
        $activity = $this->activity($settings + ['requiredpairs' => 3]);
        $ids = $this->responses($activity, $number);
        foreach (array_keys($ids) as $reviewer) {
            $others = array_values(array_diff_key($ids, [$reviewer => 0]));
            foreach ([[0, 1], [1, 2], [2, 3], [3, 4]] as [$winner, $loser]) {
                if (isset($others[$loser])) {
                    $this->generator->create_comparison([
                        'peercheckid' => $activity->id,
                        'reviewerid' => $reviewer,
                        'winnerid' => $others[$winner],
                        'loserid' => $others[$loser],
                    ]);
                }
            }
        }
        return [$activity, $ids];
    }

    /**
     * Grade in the gradebook.
     *
     * @param local\activity $activity
     * @param int $userid
     * @return float|null
     */
    private function grade(local\activity $activity, int $userid): ?float {
        $grades = grade_get_grades($this->course->id, 'mod', 'peercheck', $activity->id, $userid);
        $grade = $grades->items[0]->grades[$userid]->grade;
        return $grade === null ? null : (float) $grade;
    }

    /**
     * Runs the scheduled task without its output.
     */
    private function run_task(): void {
        ob_start();
        (new task\recalculate())->execute();
        ob_end_clean();
    }

    /**
     * The three parts of the grade.
     */
    public function test_percent(): void {
        $weights = (object) ['weightsub' => 40, 'weightrev' => 40, 'weightqual' => 20];
        $this->assertEqualsWithDelta(100, grades::percent($weights, 1, 1, 100), 0.001);
        $this->assertEqualsWithDelta(80, grades::percent($weights, 1, 1, 0), 0.001);
        $this->assertEqualsWithDelta(50, grades::percent($weights, 1, 0, 50), 0.001);
        $this->assertEqualsWithDelta(100, grades::percent($weights, 1, 1, null), 0.001);
        $only = (object) ['weightsub' => 0, 'weightrev' => 0, 'weightqual' => 100];
        $this->assertNull(grades::percent($only, 1, 1, null));
    }

    /**
     * Grades arrive after the end, not before, and follow the ranking.
     */
    public function test_grades_after_the_end(): void {
        global $DB;
        [$activity, $ids] = $this->ranked(['timeclose' => $this->clock->time() + 1000]);
        $users = array_keys($ids);
        $this->run_task();
        $this->assertNull($this->grade($activity, $users[0]));
        $this->assertGreaterThan(1500, $DB->get_field('peercheck_submissions', 'elorating', ['id' => $ids[$users[0]]]));
        $this->clock->bump(2000);
        $this->run_task();
        $this->assertEqualsWithDelta(100, $this->grade($activity, $users[0]), 0.01);
        $this->assertEqualsWithDelta(80, $this->grade($activity, $users[5]), 0.01);
        $this->assertSame([], recalculation::due(), 'Nothing is left to do');
        $this->assertNull($this->grade($activity, $this->learner()));
    }

    /**
     * Without an end grades are written each time. New votes make the activity due again.
     */
    public function test_grades_without_end(): void {
        [$activity, $ids] = $this->ranked();
        $this->run_task();
        $this->assertEqualsWithDelta(100, $this->grade($activity, array_key_first($ids)), 0.01);
        $this->clock->bump(10);
        $this->run_task();
        $this->assertSame([], recalculation::due());
        [$first, $second] = array_values($ids);
        $vote = ['peercheckid' => $activity->id, 'reviewerid' => array_key_last($ids), 'winnerid' => $second, 'loserid' => $first];
        $this->generator->create_comparison($vote);
        $this->assertCount(1, recalculation::due());
    }

    /**
     * Grades on a scale use all its steps.
     */
    public function test_scale(): void {
        $scale = $this->getDataGenerator()->create_scale(['scale' => 'Poor, Fair, Good, Very good, Excellent']);
        [$activity, $ids] = $this->ranked(['grade' => -$scale->id]);
        $this->run_task();
        $this->assertEquals(5, $this->grade($activity, array_key_first($ids)));
        $this->assertEquals(4, $this->grade($activity, array_key_last($ids)));
    }

    /**
     * The calculation in groups follows the same rules as the pages.
     */
    public function test_cohort_matches_pool(): void {
        $activity = $this->activity(['groupmode' => SEPARATEGROUPS]);
        $ids = $this->responses($activity, 7);
        $users = array_keys($ids);
        $groups = [];
        foreach ([['participation' => 1], ['participation' => 1], ['participation' => 0]] as $data) {
            $groups[] = $this->getDataGenerator()->create_group($data + ['courseid' => $this->course->id])->id;
        }
        foreach ([[0, 0], [0, 1], [0, 2], [1, 2], [1, 3], [2, 4], [2, 5]] as [$group, $user]) {
            groups_add_member($groups[$group], $users[$user]);
        }
        $cohort = new cohort($activity);
        foreach ($users as $i => $userid) {
            $expected = array_map('intval', array_keys((new pool($activity, $userid))->responses('s.id')));
            $this->assertEqualsCanonicalizing($expected, array_values($cohort->peers($userid)), "Learner $i");
        }
        $this->assertCount(4, $cohort->peers($users[2]));
        $this->assertCount(0, $cohort->peers($users[4]), 'The group is not for participation');
        $this->assertCount(0, $cohort->peers($users[6]), 'No group');
    }

    /**
     * Completion needs the response and all pairs.
     */
    public function test_completion(): void {
        $activity = $this->activity([
            'requiredpairs' => 1,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmitandreview' => 1,
        ]);
        $ids = $this->responses($activity, 3);
        $userid = array_key_first($ids);
        $info = new \completion_info($this->course);
        $state = fn(): int => (int) $info->get_data($activity->cm, false, $userid)->completionstate;
        $this->assertSame(COMPLETION_INCOMPLETE, $state());
        $this->setUser($userid);
        $this->vote($activity, $userid);
        $this->assertSame(COMPLETION_COMPLETE, $state());
    }

    /**
     * Learners of a cohort that is too small complete the activity at the end.
     */
    public function test_completion_in_small_cohort(): void {
        $activity = $this->activity([
            'requiredpairs' => 3,
            'timeclose' => $this->clock->time() + 100,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmitandreview' => 1,
        ]);
        $ids = $this->responses($activity, 3);
        $userid = array_key_first($ids);
        $this->vote($activity, $userid);
        $info = new \completion_info($this->course);
        $this->assertEquals(COMPLETION_INCOMPLETE, $info->get_data($activity->cm, false, $userid)->completionstate);
        $this->clock->bump(200);
        $this->run_task();
        \cache::make('core', 'completion')->purge();
        $info = new \completion_info($this->course);
        $this->assertEquals(COMPLETION_COMPLETE, $info->get_data($activity->cm, false, $userid)->completionstate);
        $this->assertEquals(COMPLETION_INCOMPLETE, $info->get_data($activity->cm, false, array_key_last($ids))->completionstate);
    }

    /**
     * Without an end, grades and completion follow once responses are no longer accepted.
     */
    public function test_small_cohort_after_due_date(): void {
        $activity = $this->activity([
            'requiredpairs' => 3,
            'timesubmitclose' => $this->clock->time() + 100,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmitandreview' => 1,
        ]);
        $userid = array_key_first($this->responses($activity, 3));
        $this->vote($activity, $userid);
        $this->clock->bump(10);
        $this->run_task();
        $before = $this->grade($activity, $userid);
        $this->clock->bump(200);
        $this->run_task();
        $this->assertGreaterThan($before, $this->grade($activity, $userid));
        \cache::make('core', 'completion')->purge();
        $info = new \completion_info($this->course);
        $this->assertEquals(COMPLETION_COMPLETE, $info->get_data($activity->cm, false, $userid)->completionstate);
        $this->assertSame([], local\recalculation::due());
    }

    /**
     * Position and self-assessment.
     */
    public function test_calibration(): void {
        global $DB;
        [$activity, $ids] = $this->ranked();
        (new recalculation($activity))->run();
        $verdict = function (int $userid, int $confidence) use ($activity, $DB): array {
            $DB->set_field('peercheck_submissions', 'confidencepct', $confidence, ['userid' => $userid]);
            $row = $DB->get_record('peercheck_submissions', ['userid' => $userid]);
            return (new insights($activity, $userid))->calibration($row);
        };
        $first = $verdict(array_key_first($ids), 90);
        $this->assertSame(['well', 100, 17], [$first['verdict'], $first['percentile'], $first['top']]);
        $this->assertSame('under', $verdict(array_key_first($ids), 60)['verdict']);
        $this->assertSame('over', $verdict(array_key_last($ids), 60)['verdict']);
    }

    /**
     * Small cohorts get no positions.
     */
    public function test_no_position_in_small_cohort(): void {
        [$activity, $ids] = $this->ranked([], 4);
        (new recalculation($activity))->run();
        $this->assertNull((new insights($activity, array_key_first($ids)))->top_share(reset($ids)));
    }

    /**
     * The feed opens only after comparing. Schools show five responses.
     */
    public function test_access_to_responses(): void {
        foreach (['highered' => 7, 'k12' => 5] as $mode => $expected) {
            [$activity, $ids] = $this->ranked(['classmode' => $mode], 7);
            (new recalculation($activity))->run();
            $userid = array_key_first($ids);
            $insights = new insights($activity, $userid);
            $this->assertCount($expected, $insights->feed('top', 0)[0]);
            $this->assertSame(reset($ids), (int) array_key_first($insights->feed('top', 0)[0]));
            $last = end($ids);
            if ($mode === 'k12') {
                $this->assertNotNull((new insights($activity, array_key_last($ids)))->readable($last), 'The own response');
                try {
                    $insights->readable($last);
                    $this->fail('A learner must not open a weak response');
                } catch (\moodle_exception $e) {
                    $this->assertSame('error_notfound', $e->errorcode);
                }
            }
            $newcomer = $this->learner();
            $this->generator->create_submission(['peercheckid' => $activity->id, 'userid' => $newcomer]);
            try {
                (new insights($activity, $newcomer))->readable(reset($ids));
                $this->fail('Locked before comparing');
            } catch (\moodle_exception $e) {
                $this->assertSame('error_locked', $e->errorcode);
            }
        }
    }

    /**
     * Orders of the feed.
     */
    public function test_feed_orders(): void {
        global $DB;
        [$activity, $ids] = $this->ranked();
        (new recalculation($activity))->run();
        $values = array_values($ids);
        $DB->set_field('peercheck_submissions', 'discussioncount', 4, ['id' => $values[3]]);
        $DB->set_field('peercheck_submissions', 'discussioncount', 9, ['id' => $values[4]]);
        $insights = new insights($activity, array_key_first($ids));
        $this->assertSame([$values[4], $values[3]], array_map('intval', array_keys($insights->feed('discussed', 0)[0])));
        $controversial = $insights->feed('controversial', 0)[0];
        $this->assertNotEmpty($controversial);
        $this->assertArrayNotHasKey($values[0], $controversial, 'It has won every time');
    }

    /**
     * A hidden grade holds the results back, which would tell it.
     */
    public function test_hidden_grade_holds_results(): void {
        [$activity, $ids] = $this->ranked();
        (new recalculation($activity))->run();
        $userid = array_key_first($ids);
        $this->assertSame(progress::INSIGHTS, (new progress($activity, $userid))->state());
        $this->assertTrue((new studypack($activity, $userid))->is_available());
        \grade_item::fetch(['itemmodule' => 'peercheck', 'iteminstance' => $activity->id])->set_hidden(1);
        $this->assertSame(progress::HELD, (new progress($activity, $userid))->state());
        $this->assertFalse((new studypack($activity, $userid))->is_available());
        $this->expectExceptionMessage(get_string('error_locked', 'mod_peercheck'));
        (new insights($activity, $userid))->readable(reset($ids));
    }

    /**
     * The study pack opens at the end and contains picks beside the best five.
     */
    public function test_studypack(): void {
        global $DB;
        [$activity, $ids] = $this->ranked(['timeclose' => $this->clock->time() + 100], 7);
        $userid = array_key_first($ids);
        $DB->set_field('peercheck_submissions', 'isinstructorpick', 1, ['id' => end($ids)]);
        $this->assertFalse((new studypack($activity, $userid))->is_available());
        $this->assertTrue((new studypack($activity, $this->learner('teacher')))->is_available());
        $this->clock->bump(200);
        $this->run_task();
        $activity = $this->reload($activity);
        $pack = new studypack($activity, $userid);
        $this->assertTrue($pack->is_available());
        $entries = $pack->entries();
        $this->assertCount(6, $entries);
        $this->assertTrue($entries[5]['pick']);
        $this->assertNotEmpty($entries[0]['reasons']);
        $this->assertFalse((new studypack($activity, $this->learner()))->is_available());
    }

    /**
     * The PDF has a font with the letters of the responses, and the font of the site comes first.
     */
    public function test_pdf_font(): void {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');
        $this->assertSame('freesans', studypack::pdf_font(new \pdf(), 'Größe, Ελληνικά, p<0.05'));
        $arabic = "\u{0645}\u{0631}\u{062D}\u{0628}\u{0627} \u{7D30} \u{1F600}";
        $document = new \pdf();
        $this->assertSame('freeserif', studypack::pdf_font($document, $arabic));
        // Chinese characters and emojis beside Arabic letters gave a PHP warning.
        $document->SetFont('freeserif', '', 10);
        $document->AddPage();
        $document->writeHTML(studypack::printable("<p>{$arabic}</p>"));
        $this->assertStringStartsWith('%PDF', $document->Output('', 'S'));
        $CFG->pdfexportfont = 'kozminproregular';
        $this->assertSame('kozminproregular', studypack::pdf_font(new \pdf(), $arabic));
    }

    /**
     * Upvotes, questions and replies.
     */
    public function test_interactions(): void {
        global $DB;
        [$activity, $ids] = $this->ranked();
        [$author, $reader] = array_keys($ids);
        $id = $ids[$author];
        $interactions = new interactions($activity, $reader);
        $this->assertSame([true, 1], $interactions->toggle_upvote($id));
        $this->assertSame([false, 0], $interactions->toggle_upvote($id));
        $interactions->write($id, 0, 'How large was the sample, n<30?');
        $question = array_key_first(interactions::questions($id));
        $refused = [
            fn() => (new interactions($activity, $author))->toggle_upvote($id),
            fn() => $interactions->write($id, $question, 'I reply as somebody else'),
            fn() => (new interactions($activity, $author))->write($id, 0, 'I ask myself'),
        ];
        foreach ($refused as $number => $action) {
            try {
                $action();
                $this->fail("Action $number");
            } catch (\moodle_exception $e) {
                $this->assertContains($e->errorcode, ['error_ownresponse', 'error_nodiscussion']);
            }
        }
        (new interactions($activity, $author))->write($id, $question, '450 people.');
        $this->assertSame('450 people.', interactions::questions($id)[$question]->reply->content);
        $this->assertEquals(2, $DB->get_field('peercheck_submissions', 'discussioncount', ['id' => $id]));
        (new moderation($activity, $this->learner('editingteacher')))->delete_message($question);
        $this->assertSame([], interactions::questions($id));
    }

    /**
     * Hiding a response takes away its votes and points. Teachers of one group cannot touch other groups.
     */
    public function test_moderation(): void {
        global $DB;
        [$activity, $ids] = $this->ranked();
        $users = array_keys($ids);
        $moderation = new moderation($activity, $this->learner('editingteacher'));
        (new interactions($activity, $users[1]))->flag($ids[$users[0]], 'Names a person');
        $moderation->act($ids[$users[0]], 'hide');
        $this->assertEqualsWithDelta(40, $this->grade($activity, $users[0]), 0.01);
        $this->assertEqualsWithDelta(100, $this->grade($activity, $users[1]), 0.01);
        $this->assertCount(5, (new insights($activity, $users[1]))->feed('top', 0)[0]);
        $moderation->act($ids[$users[0]], 'show');
        $this->assertEqualsWithDelta(100, $this->grade($activity, $users[0]), 0.01);
        $moderation->act($ids[$users[0]], 'clearflags');
        $this->assertFalse($DB->record_exists('peercheck_interactions', ['type' => 'flag']));

        $this->separate_groups($activity);
        $tutor = $this->learner('teacher');
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        groups_add_member($group, $tutor);
        groups_add_member($group, $users[2]);
        $moderation = new moderation($this->reload($activity), $tutor);
        $moderation->act($ids[$users[2]], 'pick');
        $this->expectExceptionMessage(get_string('error_notfound', 'mod_peercheck'));
        $moderation->act($ids[$users[3]], 'pick');
    }
}

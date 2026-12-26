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

use mod_peercheck\local\activity;

/**
 * Shared set-up of the tests.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base_testcase extends \advanced_testcase {
    /** @var \stdClass */
    protected \stdClass $course;

    /** @var \mod_peercheck_generator */
    protected \mod_peercheck_generator $generator;

    /** @var \frozen_clock */
    protected $clock;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->clock = $this->mock_clock_with_frozen(1800000000);
        $this->course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $this->generator = $this->getDataGenerator()->get_plugin_generator('mod_peercheck');
    }

    /**
     * Creates an activity.
     *
     * @param array $settings
     * @return activity
     */
    protected function activity(array $settings = []): activity {
        $record = $this->generator->create_instance($settings + ['course' => $this->course->id]);
        return activity::from_cmid((int) $record->cmid);
    }

    /**
     * Loads an activity again.
     *
     * @param activity $activity
     * @return activity
     */
    protected function reload(activity $activity): activity {
        return activity::from_cmid((int) $activity->cm->id);
    }

    /**
     * Switches an activity to separate groups.
     *
     * @param activity $activity
     */
    protected function separate_groups(activity $activity): void {
        global $DB;
        $DB->set_field('course_modules', 'groupmode', SEPARATEGROUPS, ['id' => $activity->cm->id]);
        rebuild_course_cache((int) $this->course->id, true);
    }

    /**
     * Creates a learner.
     *
     * @param string $role
     * @return int User id
     */
    protected function learner(string $role = 'student'): int {
        return (int) $this->getDataGenerator()->create_and_enrol($this->course, $role)->id;
    }

    /**
     * Creates learners with a response each.
     *
     * @param activity $activity
     * @param int $number
     * @return int[] Ids of the responses by user id
     */
    protected function responses(activity $activity, int $number): array {
        $ids = [];
        for ($i = 0; $i < $number; $i++) {
            $userid = $this->learner();
            $data = ['peercheckid' => $activity->id, 'userid' => $userid, 'headline' => "Response $i"];
            $ids[$userid] = (int) $this->generator->create_submission($data)->id;
        }
        return $ids;
    }

    /**
     * Response as the browser sends it.
     *
     * @param array $data
     * @return \stdClass
     */
    protected function draft(array $data = []): \stdClass {
        return (object) ($data + [
            'headline' => 'Sleep improves memory',
            'content' => 'Three studies with 450 people show it.',
            'confidencepct' => 70,
            'draftseconds' => 30,
            'pasteflags' => 1,
        ]);
    }

    /**
     * Decides the open pair of a person.
     *
     * @param activity $activity
     * @param int $userid
     * @param int|null $winner Preferred response, null for the first
     */
    protected function vote(activity $activity, int $userid, ?int $winner = null): void {
        $comparisons = new local\comparisons($activity, $userid);
        $pair = $comparisons->current();
        $this->clock->bump(20);
        $comparisons->decide((int) $pair->id, $winner ?? (int) $pair->submissionaid, 'Reason ' . random_string(60), 'clear');
    }
}

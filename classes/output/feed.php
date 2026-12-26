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

namespace mod_peercheck\output;

use mod_peercheck\local\activity;
use mod_peercheck\local\insights;
use mod_peercheck\local\interactions;
use mod_peercheck\local\text;

/**
 * Cards with responses of the cohort, and one response in full.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feed {
    /** @var insights */
    private readonly insights $insights;

    /**
     * Feed for one person.
     *
     * @param activity $activity
     * @param int $userid
     */
    public function __construct(
        /** @var activity */
        private readonly activity $activity,
        /** @var int */
        private readonly int $userid
    ) {
        $this->insights = new insights($activity, $userid);
    }

    /**
     * Data for one page of cards.
     *
     * @param string $sort
     * @param int $page From 0
     * @return array
     */
    public function export(string $sort, int $page): array {
        global $DB;
        $sort = in_array($sort, insights::SORTS, true) ? $sort : 'top';
        [$rows, $more] = $this->insights->feed($sort, $page);
        $upvoted = [];
        if ($rows) {
            [$in, $params] = $DB->get_in_or_equal(array_keys($rows));
            $select = "userid = ? AND type = ? AND submissionid $in";
            $params = array_merge([$this->userid, interactions::UPVOTE], $params);
            $upvoted = $DB->get_records_select_menu('peercheck_interactions', $select, $params, '', 'submissionid, id');
        }
        $sorts = [];
        foreach (insights::SORTS as $name) {
            $label = get_string('sort_' . $name, 'mod_peercheck');
            $sorts[] = ['name' => $name, 'label' => $label, 'selected' => $name === $sort];
        }
        $restricted = $this->insights->is_restricted();
        return [
            'cards' => array_values(array_map(fn(\stdClass $row): array => $this->card($row, isset($upvoted[$row->id])), $rows)),
            'sorts' => $restricted ? [] : $sorts,
            'sort' => $sort,
            'restricted' => $restricted,
            'first' => $page === 0,
            'more' => $more,
            'nextpage' => $page + 1,
        ];
    }

    /**
     * Data for one card.
     *
     * @param \stdClass $row Row of the response
     * @param bool $upvoted Whether the person has given an upvote
     * @return array
     */
    private function card(\stdClass $row, bool $upvoted): array {
        $own = (int) $row->userid === $this->userid;
        $top = $this->activity->is_k12() && !$this->insights->staff ? null : $this->insights->top_share((int) $row->id);
        return [
            'id' => (int) $row->token,
            'alias' => $row->aliasname,
            'top' => $top !== null && $top <= 50 ? get_string('topshare', 'mod_peercheck', $top) : '',
            'pick' => (bool) $row->isinstructorpick,
            'own' => $own,
            'headline' => $row->headline,
            'preview' => text::preview((string) $row->content),
            'upvotes' => (int) $row->upvotecount,
            'upvoted' => $upvoted,
            'canupvote' => !$own && $this->activity->is_open()
                && has_capability('mod/peercheck:submit', $this->activity->context, $this->userid),
        ];
    }

    /**
     * Data for one response in full.
     *
     * @param int $submissionid
     * @return array
     */
    public function export_response(int $submissionid): array {
        global $DB;
        $row = $this->insights->readable($submissionid);
        $conditions = ['submissionid' => $row->id, 'userid' => $this->userid, 'type' => interactions::UPVOTE];
        $card = $this->card($row, $DB->record_exists('peercheck_interactions', $conditions));
        $moderate = has_capability('mod/peercheck:moderate', $this->activity->context, $this->userid);
        $discussion = !$this->activity->is_k12();
        $questions = [];
        foreach ($discussion ? interactions::questions((int) $row->id) : [] as $question) {
            $questions[] = [
                'id' => (int) $question->id,
                'text' => $question->content,
                'reply' => $question->reply ? ['id' => (int) $question->reply->id, 'text' => $question->reply->content] : false,
                'canreply' => $card['own'] && !$question->reply && $this->activity->is_open(),
                'moderate' => $moderate,
            ];
        }
        $reasons = $card['own'] || $this->insights->staff ? $this->insights->reasons($row) : [];
        $revised = $this->insights->staff ? (string) $row->revisedcontent : '';
        $flags = $moderate ? array_values(array_map(
            fn(\stdClass $flag): array => ['text' => $flag->content],
            $DB->get_records(
                'peercheck_interactions',
                ['submissionid' => $row->id, 'type' => interactions::FLAG],
                'id',
                '*',
                0,
                100
            )
        )) : [];
        return $card + [
            'content' => text::render((string) $row->content, $this->activity->context),
            'discussion' => $discussion,
            'questions' => $questions,
            'hasquestions' => (bool) $questions,
            'canask' => $discussion && $card['canupvote'],
            'canflag' => $card['canupvote'],
            'maxlength' => interactions::MAX_LENGTH,
            'moderate' => $moderate,
            'hidden' => (bool) $row->hidden,
            'flags' => $flags,
            'hasflags' => (bool) $flags,
            'revised' => $revised === '' ? '' : text::render($revised, $this->activity->context),
            'reasons' => $reasons,
            'hasreasons' => (bool) $reasons,
        ];
    }
}

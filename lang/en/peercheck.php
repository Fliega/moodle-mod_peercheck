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
 * English texts of PeerCheck.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action_compare'] = 'Compare responses';
$string['action_write'] = 'Write your response';
$string['agreement'] = 'Agreement with cohort';
$string['alias'] = '{$a->adjective} {$a->name}';
$string['aliasadjectives'] = 'Amiable, Astute, Attentive, Bold, Brave, Bright, Calm, Candid, Careful, Cheerful, Clever, Cordial, Curious, Daring, Diligent, Eager, Earnest, Eloquent, Focused, Friendly, Generous, Gentle, Graceful, Humble, Inquisitive, Insightful, Inventive, Jovial, Keen, Kind, Lively, Lucid, Mindful, Modest, Nimble, Observant, Patient, Pensive, Persistent, Playful, Polite, Quick, Quiet, Resolute, Serene, Sincere, Stoic, Thoughtful, Vivid, Witty';
$string['ask'] = 'Ask';
$string['askauthor'] = 'Ask the author a question';
$string['authorreplies'] = 'Author:';
$string['blockedwords'] = 'Blocked words';
$string['blockedwords_desc'] = 'Used in the K-12 guided mode only. Responses and reasons that contain one of these words are refused. Separate the words with commas or new lines. Leave the field empty to switch the check off.';
$string['calculated'] = 'Ratings calculated: {$a}';
$string['calendar_close'] = '{$a} closes';
$string['calendar_due'] = '{$a}: responses due';
$string['calibration'] = 'Your calibration check';
$string['checkagain'] = 'Check again';
$string['chip_clear'] = 'It is clearer, because';
$string['chip_complete'] = 'It answers the whole question, because';
$string['chip_evidence'] = 'It shows clearer evidence, because';
$string['chip_example'] = 'It uses a better example, because';
$string['chip_explains'] = 'It explains the reasons better, because';
$string['chip_order'] = 'It is easier to follow, because';
$string['chips_highered'] = 'Start your reason with one of these, if you like';
$string['chips_k12'] = 'What makes it stronger? Choose one.';
$string['choose'] = 'Response {$a} is stronger';
$string['classmode'] = 'Classroom mode';
$string['classmode_help'] = 'Both modes work with pairs of responses.

* **Higher education**: learners give a written reason for each choice, estimate their own position and read the responses of the cohort.
* **K-12 guided**: learners choose a sentence starter, read only the five strongest responses, see no position of their own and can improve their answer afterwards. A time limit is possible.';
$string['clearflags'] = 'Close these reports';
$string['compareprompt'] = 'Question for the comparison';
$string['compareprompt_code'] = 'Which solution is more correct and easier to follow?';
$string['compareprompt_help'] = 'Learners read this question above each pair. Leave it empty for the default question of the classroom mode.';
$string['compareprompt_highered'] = 'Which response provides stronger empirical evidence?';
$string['compareprompt_k12'] = 'Which answer shows clearer evidence?';
$string['comparisons'] = 'Comparisons';
$string['completiondetail:submitandreview'] = 'Submit a response and compare all pairs';
$string['completionsubmitandreview'] = 'Learner has to submit a response and compare all pairs';
$string['completionsubmitandreview_help'] = 'The activity is complete when the learner has submitted a response and decided the required number of pairs.';
$string['confidence'] = 'How strong is your response compared with the others?';
$string['confidence_help'] = 'Move the slider. 0% means weaker than all others, 100% means stronger than all others. You compare this with the view of your peers later.';
$string['confidenceshort'] = 'Confidence';
$string['connectionerror'] = 'This did not work. Check your connection and try again.';
$string['date_close'] = 'Closes:';
$string['date_close_past'] = 'Closed:';
$string['date_due'] = 'Responses due:';
$string['date_due_past'] = 'Responses were due:';
$string['date_open'] = 'Opens:';
$string['date_open_past'] = 'Opened:';
$string['deletedaccount'] = 'Deleted account';
$string['deletequestion'] = 'Delete question';
$string['draftnotsaved'] = 'Draft not saved. Trying again soon.';
$string['draftsaved'] = 'Draft saved';
$string['draftseconds'] = 'Writing time';
$string['dwellseconds'] = 'Reading time';
$string['error_blockedword'] = 'Please use friendly words. One of the words in your text is not allowed here.';
$string['error_busy'] = 'The server is busy. Please try again.';
$string['error_chip'] = 'Choose a sentence starter first.';
$string['error_closed'] = 'This activity does not accept entries at the moment.';
$string['error_confidence'] = 'Move the slider to say how strong your response is.';
$string['error_dates'] = 'This date has to be later than the date before it.';
$string['error_dwell'] = 'Read both responses first. You can choose in {$a} seconds.';
$string['error_empty'] = 'Enter a text first.';
$string['error_headline'] = 'Enter a key takeaway.';
$string['error_locked'] = 'You can read this after you have submitted a response and compared all pairs.';
$string['error_maxwords'] = 'The maximum has to be higher than the minimum.';
$string['error_maxwordscount'] = 'Your response has {$a->words} words. At most {$a->max} are allowed.';
$string['error_minwords'] = 'Your response has {$a->words} words. At least {$a->min} are needed.';
$string['error_nochoice'] = 'Choose one of the two responses.';
$string['error_nodiscussion'] = 'You cannot write here.';
$string['error_norevision'] = 'The time for improving your answer is over.';
$string['error_notfound'] = 'This response is not available.';
$string['error_ownresponse'] = 'You cannot vote for your own response.';
$string['error_pairgone'] = 'This pair is no longer available. Load the page again for a new one.';
$string['error_rationale'] = 'Explain your choice in at least {$a} characters.';
$string['error_similar'] = 'This reason is almost the same as an earlier one. Write what is special about this pair.';
$string['error_submitted'] = 'You have already submitted your response.';
$string['error_toolong'] = 'This text is too long. At most {$a} characters are allowed.';
$string['error_weights'] = 'The three weights have to add up to 100.';
$string['error_words'] = 'Enter a number from 0 to 5000.';
$string['errorsession'] = 'You are no longer logged in. Your text is still on this page. Log in again in another tab of this browser, then come back and go on here.';
$string['errortimeout'] = 'The server did not answer in time. Your text is still on this page. Try again in a moment.';
$string['event_comparison_submitted'] = 'Pair decided';
$string['event_report_viewed'] = 'Report viewed';
$string['event_response_moderated'] = 'Response moderated';
$string['event_response_submitted'] = 'Response submitted';
$string['event_studypack_viewed'] = 'Study pack viewed';
$string['exampreparation'] = 'Exam preparation';
$string['exemplars'] = 'Responses of the cohort';
$string['exemplars_highered'] = 'Anonymous responses, ranked by the choices of all peers.';
$string['exemplars_k12'] = 'The five answers your class found strongest.';
$string['feedbackreceived'] = 'What peers said about your response';
$string['feedempty'] = 'There is nothing to show here yet.';
$string['firstanswer'] = 'Your first answer';
$string['flag'] = 'Report to teacher';
$string['flag_desc'] = 'Your teacher will look at this response. The author does not see who reported it.';
$string['flagged'] = 'Reported responses';
$string['flagged_done'] = 'Thank you. Your teacher can see your report.';
$string['flagletter'] = 'Report {$a} to teacher';
$string['flagnoreason'] = 'No reason given';
$string['flagreason'] = 'Reason (optional)';
$string['flags'] = 'Reports';
$string['headline'] = 'Key takeaway';
$string['headline_help'] = 'Sum up your response in one sentence, at most 140 characters.';
$string['hideresponse'] = 'Hide response';
$string['hideresponse_desc'] = 'The response disappears for all learners, its votes no longer count, and its author gets no points for the response and the ranking. You can show it again later.';
$string['improvedanswer'] = 'Your improved answer';
$string['instructorpick'] = 'Instructor pick';
$string['learners'] = 'Learners';
$string['levelup'] = 'Level up my answer';
$string['levelup_desc'] = 'You have read the strongest answers. Now improve your own. You have {$a}, and your first answer stays saved.';
$string['levelupover'] = 'The time for improving your answer is over.';
$string['levelupstart'] = 'Improve my answer';
$string['markdownhint'] = 'Markdown and LaTeX between $$ are possible';
$string['maxsimilarity'] = 'Similarity of reasons';
$string['maxsimilarity_desc'] = 'A reason is refused if it matches an earlier reason of the same learner by this percentage or more (50 to 100).';
$string['maxwords'] = 'Maximum number of words';
$string['maxwords_help'] = '0 means no limit.';
$string['minchars'] = '{$a} characters at least';
$string['mindwell'] = 'Minimum reading time';
$string['mindwell_desc'] = 'Seconds a pair has to be open before a learner can choose (0 to 300). The time is measured on the server.';
$string['minwords'] = 'Minimum number of words';
$string['mode_highered'] = 'Higher education';
$string['mode_k12'] = 'K-12 guided';
$string['modulename'] = 'PeerCheck';
$string['modulename_help'] = 'Learners write a short response, compare pairs of anonymous responses from their peers, and then read the results.

PeerCheck builds a ranking from many simple choices between two responses. No rubric is needed.

* **Write**: a response as text, code or formula
* **Compare**: choose the stronger of two responses and explain why
* **Learn**: feedback from peers, a check of the own self-assessment and the strongest responses of the cohort

Everything runs inside Moodle. No data leaves your site.';
$string['modulenameplural'] = 'PeerCheck activities';
$string['needjavascript'] = 'This activity needs JavaScript.';
$string['nocalibration'] = 'Your position appears here as soon as at least five responses, including yours, have been compared.';
$string['nofeedback'] = 'Nobody has compared your response yet. Come back later.';
$string['noinstances'] = 'This course has no PeerCheck activities.';
$string['nolimit'] = 'No limit';
$string['noquestions'] = 'No questions yet.';
$string['norevision'] = 'No revision';
$string['notice_held'] = 'Thank you, you have finished';
$string['notice_held_desc'] = 'Your teacher has not released the results yet. You can read them here later.';
$string['notice_missedpairs'] = 'This activity is closed';
$string['notice_missedpairs_desc'] = 'You submitted a response, but not all pairs were compared in time.';
$string['notice_missedresponse'] = 'Responses are closed';
$string['notice_missedresponse_desc'] = 'You did not submit a response in time.';
$string['notice_nogroup'] = 'You are not in a group';
$string['notice_nogroup_desc'] = 'In this activity you compare responses of your own group. Ask your teacher to add you to one.';
$string['notice_norole'] = 'You can look at this activity, but your role cannot take part in it.';
$string['notice_notopen'] = 'Not open yet';
$string['notice_notopen_desc'] = 'This activity opens on {$a}.';
$string['notice_waiting'] = 'Your response is in. Waiting for others';
$string['notice_waiting_desc'] = 'There are not enough responses for your next pair yet. This page looks for new ones every minute, and you can also come back later.';
$string['openown'] = 'Open my response';
$string['openreport'] = 'Open report';
$string['openresponse'] = 'Open';
$string['othercolumn'] = 'Other response';
$string['overtime'] = 'after the time limit';
$string['packempty'] = 'No response has been compared yet.';
$string['paircounter'] = 'Pair {$a->number} of {$a->total}';
$string['pasteflags'] = 'Large pastes';
$string['peerasks'] = 'A peer asks:';
$string['peercheck:addinstance'] = 'Add a PeerCheck activity';
$string['peercheck:moderate'] = 'Pick and hide responses, delete questions and recalculate results';
$string['peercheck:submit'] = 'Submit a response and compare pairs';
$string['peercheck:view'] = 'View PeerCheck activities';
$string['peercheck:viewreport'] = 'View names and results of learners';
$string['percentile'] = 'Percentile';
$string['pick'] = 'Mark as instructor pick';
$string['pluginadministration'] = 'PeerCheck administration';
$string['pluginname'] = 'PeerCheck';
$string['preferred'] = 'Preferred your response';
$string['preferredcolumn'] = 'Preferred response';
$string['preferredother'] = 'Preferred the other response';
$string['preset_code'] = 'Code or proof critique';
$string['preset_code_desc'] = 'Learners compare solutions in code or mathematics. Up to 800 words.';
$string['preset_exitticket'] = '10-minute exit ticket';
$string['preset_exitticket_desc'] = 'K-12 mode with sentence starters, a time limit and a short revision at the end.';
$string['preset_seminar'] = 'Weekly seminar synthesis';
$string['preset_seminar_desc'] = 'Responses of 100 to 400 words with written reasons and self-assessment.';
$string['presets'] = 'Start with a preset';
$string['print'] = 'Print';
$string['privacy:metadata:core_grades'] = 'The grade is stored in the gradebook.';
$string['privacy:metadata:peercheck_comparisons'] = 'Choices between two responses';
$string['privacy:metadata:peercheck_comparisons:dwellseconds'] = 'Seconds the pair was open';
$string['privacy:metadata:peercheck_comparisons:rationale'] = 'Reason for the choice';
$string['privacy:metadata:peercheck_comparisons:reviewerid'] = 'Person who made the choice';
$string['privacy:metadata:peercheck_comparisons:starterchip'] = 'Sentence starter';
$string['privacy:metadata:peercheck_comparisons:timedecided'] = 'Time of the choice';
$string['privacy:metadata:peercheck_comparisons:winnerid'] = 'Preferred response';
$string['privacy:metadata:peercheck_interactions'] = 'Upvotes, questions, replies and reports';
$string['privacy:metadata:peercheck_interactions:content'] = 'Text';
$string['privacy:metadata:peercheck_interactions:timecreated'] = 'Time';
$string['privacy:metadata:peercheck_interactions:type'] = 'Kind of entry';
$string['privacy:metadata:peercheck_interactions:userid'] = 'Person who made the entry';
$string['privacy:metadata:peercheck_submissions'] = 'Responses';
$string['privacy:metadata:peercheck_submissions:agreement'] = 'Share of the choices of this person that match the cohort';
$string['privacy:metadata:peercheck_submissions:aliasname'] = 'Pseudonym shown to peers';
$string['privacy:metadata:peercheck_submissions:confidencepct'] = 'Confidence of the person in the own response';
$string['privacy:metadata:peercheck_submissions:content'] = 'Response';
$string['privacy:metadata:peercheck_submissions:draftseconds'] = 'Seconds spent on writing';
$string['privacy:metadata:peercheck_submissions:elorating'] = 'Rating from the choices of peers';
$string['privacy:metadata:peercheck_submissions:headline'] = 'Key takeaway';
$string['privacy:metadata:peercheck_submissions:overtime'] = 'Whether the response came after the time limit';
$string['privacy:metadata:peercheck_submissions:pasteflags'] = 'Number of pastes with more than 100 characters';
$string['privacy:metadata:peercheck_submissions:percentile'] = 'Position in the cohort';
$string['privacy:metadata:peercheck_submissions:reviewerweight'] = 'Influence of the choices of this person';
$string['privacy:metadata:peercheck_submissions:revisedcontent'] = 'Improved response';
$string['privacy:metadata:peercheck_submissions:timecreated'] = 'Start of writing';
$string['privacy:metadata:peercheck_submissions:timesubmitted'] = 'Time of submission';
$string['privacy:metadata:peercheck_submissions:userid'] = 'Author';
$string['promptinfo'] = 'Learners answer this question for each pair: {$a}';
$string['provisional'] = 'Provisional. The position changes as long as peers compare.';
$string['pseudonym'] = 'Pseudonym';
$string['questions'] = 'Questions to the author';
$string['rationale'] = 'Why is it stronger?';
$string['rationale_k12'] = 'Finish the sentence, if you like';
$string['readfirst'] = 'You can choose in {$a} seconds';
$string['readfull'] = 'Read full response';
$string['readfulllabel'] = 'Read full response of {$a}';
$string['ready'] = 'Ready?';
$string['reason'] = 'Reason';
$string['reasons'] = 'Reasons of peers';
$string['recalculate'] = 'Recalculate now';
$string['reliability'] = 'Reliability of ranking';
$string['reliability_fair'] = 'Fair. Use the ranking for feedback rather than for grades.';
$string['reliability_good'] = 'Good. The order is stable.';
$string['reliability_low'] = 'Low. Much of the order is chance so far.';
$string['reliability_none'] = 'Appears after five compared responses.';
$string['reply'] = 'Reply';
$string['report'] = 'Report';
$string['reporthint'] = 'Writing time and pastes are measured in the browser. They are hints for a conversation, not proof of anything.';
$string['reporthint_votes'] = 'Each row is one choice between two responses. Reading time is measured on the server.';
$string['requiredpairs'] = 'Pairs to compare';
$string['requiredpairs_help'] = 'Learners compare this number of pairs before they can read the results. In small groups the number is reduced automatically once no more responses can arrive.';
$string['resetresponses'] = 'Delete all responses and comparisons';
$string['response'] = 'Response';
$string['responsehdr'] = 'Response and comparisons';
$string['responses'] = 'Responses';
$string['revisiontime'] = 'Time for the revision';
$string['revisiontime_help'] = 'After comparing, learners read the strongest answers and can improve their own once within this time. The first answer is the one that counts for the ranking.';
$string['saverevision'] = 'Save improved answer';
$string['showresponse'] = 'Show response again';
$string['sort_controversial'] = 'Controversial';
$string['sort_discussed'] = 'Most discussed';
$string['sort_top'] = 'Top ranked';
$string['startwriting'] = 'Start writing';
$string['statusdraft'] = 'Draft';
$string['statushidden'] = 'Hidden';
$string['statusnone'] = 'Not started';
$string['statussubmitted'] = 'Submitted';
$string['step_compare'] = 'Compare';
$string['step_insights'] = 'Results';
$string['step_write'] = 'Write';
$string['stepdone'] = '(done)';
$string['stepsdone'] = '{$a} of 3 steps completed';
$string['studypack'] = 'Study pack';
$string['studypack_desc'] = 'The strongest responses of the cohort, picks of your teacher and the best reasons on a few pages.';
$string['studypacklater'] = 'You can open the study pack here after the end of the activity: {$a}';
$string['studypackopen'] = 'Open study pack';
$string['studypackpdf'] = 'Download PDF';
$string['submithint'] = 'After submitting you compare pairs of responses from your peers ({$a} in total). You cannot change your response afterwards.';
$string['submitresponse'] = 'Submit response';
$string['submitvote'] = 'Submit choice';
$string['task'] = 'Task';
$string['task_recalculate'] = 'Calculate PeerCheck ratings and grades';
$string['telemetrynotice'] = 'Your teacher can see how long you wrote and how often you pasted more than 100 characters at once. The pasted text itself is not recorded.';
$string['timeclose'] = 'Activity closes';
$string['timeclose_help'] = 'Until this time learners can compare. Grades are written shortly after it. Without this date grades are updated regularly while the activity runs.';
$string['timeleft'] = 'Time left:';
$string['timelimit'] = 'Time limit for writing';
$string['timelimit_help'] = 'Learners see a countdown while they write. A response after the limit is still accepted, and you see a note in the report.';
$string['timelimitinfo'] = 'You have {$a} for your answer. The time starts when you click the button.';
$string['timeopen'] = 'Activity opens';
$string['timeopen_help'] = 'Learners can start to write at this time.';
$string['timeover'] = 'Time is up. Submit your answer now.';
$string['timesubmitclose'] = 'Responses due';
$string['timesubmitclose_help'] = 'After this time no new responses are accepted. Set it earlier than the end of the activity, so that everybody has time to compare.';
$string['topshare'] = 'Top {$a}%';
$string['tracklegend'] = 'The round mark is your confidence, the line is the view of your peers ({$a}%).';
$string['unpick'] = 'Remove instructor pick';
$string['upvotes'] = 'Upvotes:';
$string['verdict_over'] = 'More confident than your peers';
$string['verdict_over_desc'] = 'Your peers ranked your response lower than you expected. Look at the reasons below and at the strongest responses.';
$string['verdict_under'] = 'Better than you thought';
$string['verdict_under_desc'] = 'Your peers ranked your response higher than you expected.';
$string['verdict_well'] = 'Well calibrated';
$string['verdict_well_desc'] = 'Your self-assessment is close to the view of your peers.';
$string['weightqual'] = 'Weight of the ranking (%)';
$string['weightqual_help'] = 'The grade has three parts that add up to 100: submitting a response on time, comparing all pairs, and the position in the ranking. If nobody has compared a response, its ranking weight goes to the other two parts.';
$string['weightrev'] = 'Weight of the comparisons (%)';
$string['weightsub'] = 'Weight of the response (%)';
$string['whypeers'] = 'Why peers preferred it';
$string['words'] = 'words';
$string['wordsany'] = 'no word limit';
$string['wordsbetween'] = '{$a->min} to {$a->max} words';
$string['wordsmax'] = 'at most {$a->max} words';
$string['wordsmin'] = 'at least {$a->min} words';
$string['youare'] = 'You are {$a}';
$string['yourconfidence'] = 'Your confidence:';
$string['yourrank'] = 'View of your peers:';
$string['yours'] = 'your response';

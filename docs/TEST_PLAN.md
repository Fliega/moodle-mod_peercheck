# Test plan

Tester: ______  Date: ______  Plugin version: ______  Moodle: ______  PHP: ______  Database: ______  Browser: ______

Copy this file before you tick anything. The numbers of the cases stay the same; new cases get new numbers.

## Setup

- A test site with Moodle 4.5 to 5.3 on PostgreSQL or MariaDB, with cron running. Never use a production site: the script
  below creates accounts.
- *Site administration > Development > Debugging*: level DEVELOPER, messages displayed.
- *Site administration > Plugins > Activity modules > PeerCheck*: set the minimum reading time to 0 seconds, except for TP-24.

```bash
php mod/peercheck/tests/fixtures/real_course.php --learners=60 --password='choose one'
```

In Moodle 5.1 and later the path starts with `public/`. The script prints the addresses and names. It is only in the
repository, not in the ZIP file of a release.

## Test data

`N` stands for the number of the course, for example `peer1teacher` in the course PEER1.

| What | Details |
|---|---|
| Course | "Statistics A & B", groups Seminar 1 to Seminar 6 |
| "Exit question" | Higher education, no groups, 3 pairs, 100 points |
| "Seminar question" | The same with separate groups |
| "Class question" | K-12 guided mode, 10 minutes for writing, 3 minutes for the revision |
| `peerNteacher` | Teacher who edits |
| `peerNtutor` | Teacher who does not edit, member of Seminar 1 |
| `peerNnogroup` | Teacher who does not edit, in no group |
| `peerN1`, `peerN7` ... | Learners of Seminar 1; `peerN2`, `peerN8` ... of Seminar 2 |
| `peerN3`, `peerN6`, `peerN9` ... | Have written, but not compared |
| The last learner | Has not written anything (`peerN60`) |
| The one before | Has left a draft (`peerN59`) |

The responses hold a list, a formula, code, a text of 1,900 characters, `p<0.05`, `A & B`, and one line in Arabic, Greek,
Cyrillic and Chinese letters with an emoji.

## Automatic tests

From the folder of Moodle:

| What | Command | Passed when |
|---|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite mod_peercheck_testsuite` | OK, no failures |
| One unit test | `vendor/bin/phpunit --filter test_studypack mod/peercheck/tests/results_test.php` | OK |
| Browser | `php admin/tool/behat/cli/run.php --tags=@mod_peercheck` | all scenarios passed |
| One scenario | add `--name="A draft is not given up"` | 1 scenario passed |
| JavaScript | `node --test 'tests/js/*.test.mjs'` in the folder of the plugin, Node 22.15 or newer | `fail 0` |
| Code style and build | `npx grunt amd stylelint gherkinlint` in the folder of the plugin | no errors, `amd/build` unchanged |

## Short round

About 15 minutes.

- [ ] TP-01 As `peerN60`, open "Exit question". Write the takeaway "n<30 is weak" and a sentence. After 20 seconds the page says
  *Draft saved*.
- [ ] TP-02 Load the page again. The draft is there.
- [ ] TP-03 Choose *Submit response* without moving the slider. The page asks for it. Move it and submit: a pair appears, with
  pseudonyms and no names.
- [ ] TP-04 Choose a response, write a reason of more than 40 characters, submit. Pair 2 of 3 follows.
- [ ] TP-05 After the third pair the calibration check, the reasons of others and the responses of the cohort are shown.
- [ ] TP-06 Open a response of somebody else, vote for it, and ask "Why n<30?". As the author, answer it.
- [ ] TP-07 As `peerNteacher`, open "Exit question": responses, comparisons and reliability are shown. The report lists everybody
  with name and pseudonym.
- [ ] TP-08 Mark a response as instructor pick. It is in the study pack.
- [ ] TP-09 *Download PDF* in the study pack opens a file with the texts of the strongest responses.
- [ ] TP-10 As `peerNtutor`, the report of "Seminar question" lists only Seminar 1. As `peerNnogroup` it is empty.
- [ ] TP-11 Open the activity at 390 pixels as learner and teacher. Only the table of the report scrolls sideways.
- [ ] TP-12 The console of the browser is empty, and no page shows a PHP notice.

## Writing

- [ ] TP-20 With a minimum of 10 and a maximum of 20 words, 9 and 21 words are refused and the number of words is named.
- [ ] TP-21 A takeaway of 141 characters and a response of more than 20,000 characters are refused.
- [ ] TP-22 `<script>alert(1)</script>` and `<b>n<30</b>` in a response are shown as typed, in the pair, the cohort and the PDF.
- [ ] TP-23 Click *Submit response* twice fast, or in two tabs: one response is stored, the second tab says that it was submitted.
- [ ] TP-24 With a minimum reading time of 15 seconds the choice is locked for 15 seconds. A request sent earlier is refused by the
  server.
- [ ] TP-25 K-12: the clock runs from the start. A response after the limit is accepted and marked in the report.
- [ ] TP-26 K-12: a word from the list of blocked words is refused in response, reason and revision.
- [ ] TP-27 K-12: *Improve my answer* can be used once, for 3 minutes. Afterwards the text is saved by itself.

## Comparing and ranking

- [ ] TP-30 Nobody gets the own response or the same pair twice. (Unit test)
- [ ] TP-31 "short" and forty dots are refused as a reason. So is the reason of the last pair with one more letter.
- [ ] TP-32 Two learners who are the only ones with a response wait. When a third one submits, the page shows a pair within a
  minute. (Browser test)
- [ ] TP-33 The teacher sets the question "Who explains p<0.05 & n>30 better?". Learners see it in full. (Browser test)
- [ ] TP-34 Thirty learners vote at the same moment. The number of comparisons rises by thirty and is equal to the sum of wins.
- [ ] TP-35 Somebody who always chooses against the others has less influence after the next calculation. (Unit test)

## Deadlines and grades

- [ ] TP-40 Set *Responses due* to a time in the past. `peerN60` reads that responses are closed; the draft of `peerN59` cannot be
  submitted. Comparing goes on.
- [ ] TP-41 Set *Activity closes* to the past and run the task *Calculate PeerCheck ratings and grades*. `peerN3`, who has not
  compared, reads that pairs are missing.
- [ ] TP-42 Check one grade by hand: 40 for the response, 40 x compared pairs / 3, and 20 x percentile / 100. The gradebook shows
  the sum.
- [ ] TP-43 Run the task again. No grade changes.
- [ ] TP-44 Hide a response as teacher. Its author loses the points for the response and the position, others do not see it any
  more, and votes on it do not count. Show it again: the grade is the same as before.
- [ ] TP-45 Hide the grade in the gradebook. Learners read that the results come later.
- [ ] TP-46 With a scale instead of points, the grade is a value of the scale. (Unit test)
- [ ] TP-47 Change the closing date after the end. Grades are calculated again, not lost.

- [ ] TP-48 An activity with 3 pairs and the completion condition: a learner decides 2. Set the number of pairs to 2 and run the task.
  The learner reads the results, and the activity is complete without another choice. (Unit test)
- [ ] TP-49 As `peerN60`, open the activity after *Responses due*. Move the date into the future: the same person can write and compare.
  (Browser test)

## Groups and refused access

- [ ] TP-50 In "Seminar question", `peerN1` sees responses of Seminar 1 only, in pairs, cohort and study pack.
- [ ] TP-51 `peerNtutor` can pick and hide responses of Seminar 1. A request with the number of a response of Seminar 2 is refused.
- [ ] TP-52 Download both tables of the report as CSV as `peerNtutor`: no name of Seminar 2.
- [ ] TP-53 A learner in no group submits a response in "Seminar question" and reads that a group is missing.
- [ ] TP-54 Before all pairs are done, requests for the cohort, votes, questions and the study pack are refused.
- [ ] TP-55 The number of a response of "Seminar question" does not work in "Exit question".
- [ ] TP-56 The source of the page for a learner holds random numbers for responses, no user numbers, names or ratings.
- [ ] TP-57 Somebody who is not in the course and a visitor without a login get nowhere.

- [ ] TP-58 Make a group "Chat" that is not for participation, with `peerNtutor` and somebody of Seminar 2. The report of the tutor
  does not change. (Browser test)
- [ ] TP-59 Move a learner who has an open pair to another group. The old pair is refused, and the next one comes from the new group.
  (Unit test)

## Failures

- [ ] TP-60 Write a draft, log out in a second tab, write on and wait 20 seconds. The page stays and says beside the button that you
  are no longer logged in. Log in again in the second tab and go back: within 20 seconds the page says *Draft saved*. (Browser
  test with a reason)
- [ ] TP-61 Write a draft with the network switched off. The page says *Draft not saved* and saves it when the network is back.
- [ ] TP-62 Write a reason and close the tab before *Submit choice*. The browser asks. After *Submit choice* it does not. (Browser
  test)
- [ ] TP-63 With a server that needs 7 seconds for each answer, drafts are stored once and nothing is lost.
- [ ] TP-64 A teacher hides a response while somebody compares it. The vote is refused with the hint to load the page again, and
  another pair appears.

- [ ] TP-65 The same as TP-60, but somebody else logs in in the second tab. Nothing is stored in the name of that person. (JavaScript
  test)
- [ ] TP-69 As `peerN60`, write a draft in one tab, log out in a second one and stay there for a minute with the login page open. Log
  in: the new login holds, and no request comes from the first tab before you go back to it. (JavaScript test)
- [ ] TP-66 Stop the web server without closing its connections, or hold it in a debugger, and press *Submit choice*. After 30 seconds
  the page says that the server did not answer, and the button works again. (JavaScript test)
- [ ] TP-67 As the first learner of an activity, hand in and scroll down to the task while you wait. The page does not move, and a pair
  appears within a minute after two others have written. (JavaScript test)
- [ ] TP-68 Report a response, close it and open another one. The thanks for the report are gone. (JavaScript test)

## Backup, reset and privacy

- [ ] TP-70 Back the course up with user data and restore it twice. Responses, pseudonyms, votes, positions and grades are the same
  as in the original. Pairs without a choice are left out.
- [ ] TP-71 Copy the activity: settings only.
- [ ] TP-72 Reset the course with *Delete all responses and comparisons*. Grades are gone as well.
- [ ] TP-73 Export the data of `peerN1`. It holds the own texts and no name of others.
- [ ] TP-74 Delete the data of `peerN1`. The positions of the others do not change.
- [ ] TP-75 A study pack with Arabic letters: they are joined, emojis and Chinese letters are boxes. With
  `$CFG->pdfexportfont = 'kozminproregular'` the Chinese letters are printed.

- [ ] TP-76 Delete the account of somebody who has compared. The report says *Deleted account* instead of the name. Run the task: the
  table `grade_grades` has no new row for the account. (Unit test)
- [ ] TP-77 Paste a text and submit it at once. The report shows a writing time of 0 or a few seconds, never "now".
- [ ] TP-78 Switch an activity from higher education to K-12 while one learner writes, one compares and one reads. All three can go on,
  and nobody sees a position. (Unit test)

## Real test

Run the script twice, with 66 and with 300 learners, on Moodle 5.3 and PostgreSQL 18.

1. As learner without a response, go through writing, three pairs and the results (TP-01 to TP-06).
2. As teacher, work with overview, report, picks, hiding and both downloads.
3. Let 30 learners open their pair and vote at the same moment (TP-34).
4. Pass both deadlines and compare all grades with the formula of TP-42.
5. End the session of a learner who is writing (TP-60).
6. Back up, restore twice, reset, export and delete (TP-70 to TP-74).
7. Look at all pages at 390 and 1366 pixels, light and dark.
8. Read the PHP log. It has no line from the code of the plugin.

To count the queries, set `$CFG->perfdebug = 15` and read the foot of the page.

| Measured with 1.0.2 | 66 learners | 300 learners | Limit |
|---|---|---|---|
| Votes in one activity | 132 | 597 | |
| Queries, overview of the teacher | 72 | 72 | the same for both sizes |
| Queries, page of a learner with results | 81 | 82 | 5 more at most |
| Queries, report | 67 | 67 | the same for both sizes |
| Time, any of these pages | 0.2 s | 0.3 s | 1 s |
| Hiding a response, with all ratings and grades | | 2.4 s | 10 s |
| 30 pages with a new pair at once | | 5.6 s | 15 s |
| 30 votes at once | | 0.9 s | 5 s |
| Study pack as PDF | 0.3 s | | 10 s |

Measured on a laptop with all services in containers.

## Tracing a bug

- Tables: `peercheck_submissions` (one row for each person, `submitted`, `hidden`, `percentile`), `peercheck_comparisons`
  (`timedecided` 0 is a pair that is still open), `peercheck_interactions` (votes, questions, flags).
- Grades are missing: with a closing date they come only after it. Look at `timefinalised` in the table `peercheck` and run
  `php admin/cli/scheduled_task.php --execute='\mod_peercheck\task\recalculate'`.
- "This pair is no longer available": a response of the pair was hidden, or its author left the group.
- Nobody gets a pair: count the responses in the group of the person. Two others are needed.
- Results are held back: the grade is hidden in the gradebook.

A bug report needs the versions from the first line, the role, the steps, and the message with debugging on.

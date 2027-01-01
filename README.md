<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="PeerCheck. Why is the sky blue, and which of two answers is stronger? A learner chooses answer B and says why. From many such choices comes a ranking under pseudonyms, with B in third place."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-mod_peercheck/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/reference.md#how-the-ranking-works"><img src="docs/images/button-ranking.svg" width="206" alt="How the ranking works"></a>
</p>

What mark would you give answer B? Hard to say. Is it stronger than A? You probably know already. PeerCheck is a Moodle activity
for peer assessment that asks only the second question.

<table>
<tr>
<td width="45%" valign="top">

**Write.** Everybody answers the task and says how strong they think their answer is.

**Compare.** Each learner reads a few pairs without names, chooses the stronger answer and writes a reason.

**Look back.** Authors read these reasons, and see their own estimate next to the view of their peers.

**Revise.** The strongest answers, the picks of the teacher and the best reasons become a study pack.

</td>
<td width="55%" valign="top"><img src="docs/screenshots/results.png" alt="Results of one learner: own confidence 80 percent, view of the peers 93 percent, the reasons of three peers, and the ranked answers of the cohort under pseudonyms"></td>
</tr>
</table>

### Can I grade with it?

You can: the grade has three weighted parts, for submitting, comparing and the position in the ranking. But with three pairs per
learner, an answer is compared only about six times. That is good for feedback and gives a rough order. If the ranking should
count for more, set more pairs, and look at the reliability figure in the report first.

<details>
<summary><b>What if somebody just clicks through?</b> A minimum reading time, a reason, and less influence</summary>

<br>

A pair has to be open for 15 seconds before a choice counts; the server measures this, and you can change it. A reason is
required, and a copied one is refused. Who chooses against everybody else most of the time gets less influence on the ranking.

</details>

<details>
<summary><b>With younger learners</b>: sentence starters, and nobody sees a low rank</summary>

<br>

In the K-12 guided mode, learners pick the beginning of a sentence, see only the five strongest answers, and improve their own
answer at the end. The administrator can set a list of blocked words.

</details>

<details>
<summary><b>Who sees what</b>: pseudonyms for learners, names for teachers, nothing for other servers</summary>

<br>

The report also shows how long somebody wrote and how often more than 100 characters were pasted at once. Learners are told
before they write. These are hints, not proof. With separate groups, learners compare within their group. No AI service is
involved.

</details>

<details>
<summary><b>Limits</b>: text only, and the first learners have to wait</summary>

<br>

- Pairs exist only when at least two other answers are there. Set *Responses due* earlier than *Activity closes*.
- Files and pictures cannot be attached.
- Positions are shown from five compared answers on.
- The Moodle App opens the activity in the browser.

</details>

**Install** (Moodle 4.5 to 5.3): the [ZIP](https://github.com/Fliega/moodle-mod_peercheck/releases) goes to `mod/peercheck`, from 5.1 `public/mod/peercheck`. Cron has to run,
because it calculates ratings and grades.

## Quality

<details>
<summary>78 unit tests, and one activity with 300 learners and 597 comparisons. Not tried on Firefox, Safari or MySQL.</summary>

<br>

| What | How much (version 1.0.3; rows marked * are from 1.0.2) |
|---|---|
| Unit tests | 78 tests with 706 checks, Moodle 4.5 and 5.3, each on PostgreSQL and MariaDB |
| Browser tests | 11 scenarios with 237 steps in Chrome, Moodle 4.5 and 5.3 |
| JavaScript tests | 26 tests in Node.js 22, among them a silent server and an ended login |
| Trial * | 66 and 300 learners with 132 and 597 comparisons in one activity; all grades equal the formula |
| Same moment * | 30 votes in 0.9 seconds, none lost or counted twice |
| Access * | teacher, tutor of one group, tutor without a group, learner, outsider, visitor |
| Outages * | session ended, network off, 7 seconds for each answer, a response hidden during a comparison |

Also not tested: a screen reader, and more than 30 people at the same moment. The [test plan](docs/TEST_PLAN.md) describes the
cases and the test data.

</details>

---

[Reference](docs/reference.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | [Contribute](CONTRIBUTING.md) | GPL v3 or later, by [Fliega](http://fliega.com), no warranty

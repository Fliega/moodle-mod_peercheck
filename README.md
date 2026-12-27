# PeerCheck for Moodle

Peer assessment by comparison. Learners write a short response, compare pairs of anonymous responses from their peers,
and then see where their own work stands and why.

[![CI](https://github.com/Fliega/moodle-mod_peercheck/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-mod_peercheck/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-mod_peercheck?include_prereleases&label=release)](https://github.com/Fliega/moodle-mod_peercheck/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [Compatibility](#compatibility) · [Installation](#installation) · [Usage](#usage) ·
[Changelog](CHANGELOG.md) · [Support](SUPPORT.md)

![Two anonymous responses side by side with the question which one is stronger](docs/screenshots/compare.png)

## Overview

Judging whether one text is stronger than another is easier than giving it a mark. PeerCheck builds on this: each learner
reads a few pairs, chooses the stronger response and writes a reason. From all choices the activity calculates a ranking,
the feedback for each author, and a grade.

The whole process is included: writing with drafts, anonymous pairs, ratings, written feedback, self-assessment, grades,
completion, moderation, reports and a study pack for revision. There is one edition with every function. It is free, has
no fee per student and no limit on courses, and runs inside your Moodle site. Learners need no other account, no text
leaves the server, and no AI service is involved.

## Features

**For learners**

- Writing with Markdown, LaTeX and code, a word counter, and drafts that are saved automatically
- Pairs of responses under pseudonyms; results open after the own response and all pairs are done
- Written reasons from peers for every comparison of the own response
- Calibration check: the own confidence next to the view of the peers
- Responses of the cohort, sorted by rank, discussion or disagreement, with upvotes and questions to the author
- Study pack with the strongest responses, picks of the teacher and the best reasons, as a page or PDF

**For schools (K-12 guided mode)**

- Sentence starters instead of long written reasons, and an optional time limit
- Learners see the five strongest answers and never a low rank of their own
- A short revision at the end, in which learners improve their own answer
- A list of blocked words, set by the administrator

![Results in the K-12 guided mode with the button to improve the own answer](docs/screenshots/school.png)

**For teachers**

- Three presets: exit ticket, seminar synthesis, critique of code or proofs
- Grade from three weighted parts: submitting, comparing, and the position in the ranking
- Report with progress, position, confidence, agreement with the cohort, writing time and reading time, with download
- A figure for the reliability of the ranking, so that you can judge how much weight it can carry
- Instructor picks, hiding of responses, and reports from learners
- Separate groups, activity completion, course reset, backup and restore

![Results of a learner with calibration check, study pack and responses of the cohort](docs/screenshots/results.png)

## How the ranking works

1. The server draws the pairs. Responses with few comparisons come first, and nobody sees the own response or the same
   pair twice.
2. Each choice changes both ratings at once (Elo). A scheduled task calculates all ratings again from all choices
   (Bradley-Terry model), so that the order of the choices does not matter.
3. The choices of each person are compared with those of everybody else. Who chooses against the cohort most of the time
   gets less influence on the ranking.

Careless choices are made harder: a pair has to be open for a minimum time, which the server measures, a reason is
required, and copied reasons are refused.

With three pairs per learner, a response is compared about six times. This gives useful feedback and a rough order. For
grades that depend on the ranking, use more pairs and look at the reliability figure first.

## Compatibility

| | |
| --- | --- |
| Component | `mod_peercheck` |
| Install path | `mod/peercheck` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.2 (stable) |
| Dependencies | None |

## Quality

| What | How much (version 1.0.2) |
| --- | --- |
| Unit tests | 64 tests with 378 checks, on Moodle 4.5 (PostgreSQL) and Moodle 5.3 (PostgreSQL and MariaDB) |
| Browser tests | 8 scenarios with 150 steps in Chrome, on Moodle 5.3 |
| Trial with learners | 66 and 300 learners with 132 and 597 comparisons in one activity; all grades equal the formula |
| At the same moment | 30 votes in 0.9 seconds, none lost or counted twice |
| Access | Services called as teacher, tutor of one group, tutor without a group, learner, outsider and visitor |
| Failures | Ended session, network switched off, server with 7 seconds for each answer, response hidden during a comparison |

Not tested: Firefox and Safari, a screen reader, MySQL, and more than 30 people at the same moment. The figures come from a test
site and do not replace a trial on your own site. The [test plan](docs/TEST_PLAN.md) describes the cases and the test data.

## Installation

1. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-mod_peercheck/releases) and upload it
   under *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to `mod/peercheck`
   (`public/mod/peercheck` in Moodle 5.1 and later).
2. Open *Site administration > Notifications* and complete the installation.
3. Check that cron runs. Ratings and grades are calculated by the task *Calculate PeerCheck ratings and grades*.

## Configuration

Under *Site administration > Plugins > Activity modules > PeerCheck*:

| Setting | Default | Meaning |
| --- | --- | --- |
| Minimum reading time | 15 seconds | Time a pair has to be open before a learner can choose |
| Similarity of reasons | 80 % | From this match on, a repeated reason of the same learner is refused |
| Blocked words | A short English list | Refused in the K-12 guided mode; add words in your language |

## Usage

1. Add the activity *PeerCheck* to a course, choose a preset, and describe the task.
2. Under *Timing*, set *Responses due* earlier than *Activity closes*, so that everybody has time to compare.
3. Under *Response and comparisons*, set the number of pairs. Three to five are common.
4. Learners write, compare, and read their results.
5. Open the report for progress, reported responses and single choices. Mark good examples as instructor picks.

Grades are written after the closing date. Without a closing date they are updated while the activity runs. If you hide the
grade in the gradebook, the results of the learners are held back until you show it.

![Overview for teachers with responses, comparisons and reliability](docs/screenshots/overview.png)

## Capabilities

| Capability | Default roles | Purpose |
| --- | --- | --- |
| `mod/peercheck:addinstance` | Editing teacher, manager | Add the activity |
| `mod/peercheck:view` | Student, teachers, manager | Open the activity |
| `mod/peercheck:submit` | Student | Write a response and compare pairs |
| `mod/peercheck:viewreport` | Teacher, editing teacher, manager | See names and results |
| `mod/peercheck:moderate` | Teacher, editing teacher, manager | Pick and hide responses, delete questions, recalculate |

## Security and privacy

- Learners see pseudonyms only. Teachers see the names in the report.
- With separate groups, learners compare within their groups, and teachers without access to all groups see only their own.
- The report shows how long somebody wrote and how often more than 100 characters were pasted at once. Learners are told
  about this before they write. The pasted text is not recorded. These values are hints, not proof.
- The Privacy API is implemented. When a person is erased, response, reasons and messages are removed. The bare choices
  stay without a name, so that the results of others do not change.
- The plugin sends no data to other servers.

## Known limitations

- The first learners have to wait until at least two other responses are there.
- Responses are text. Files and pictures cannot be attached.
- Positions are shown from five compared responses on.
- The Moodle App opens the activity in the browser.
- Emojis are boxes in the PDF. Chinese, Japanese and Korean letters need a font for PDF files that the administrator sets
  with `$CFG->pdfexportfont`.
- LaTeX needs a filter such as MathJax. In the PDF, formulas appear as source text.

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)
- Notes on upgrades: [UPGRADING.md](UPGRADING.md)

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Licensed under the [GNU General Public License v3 or
later](LICENSE). Provided without warranty; use at your own risk.

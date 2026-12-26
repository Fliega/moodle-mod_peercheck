# Listing for the Moodle plugins directory

## Name

PeerCheck: peer assessment by comparison

## Short summary

Free peer assessment activity for Moodle 4.5 to 5.3: students write, compare anonymous pairs and get written peer feedback, a ranking and a grade. Comparative judgement for higher education and schools.

## Description

### Peer feedback that students can give

Many students find it hard to mark the work of others with a rubric. Most of them can tell which of two answers is stronger, and say why. PeerCheck is a peer assessment and peer review activity built on this idea, known as comparative judgement.

Each student writes a short response. Then the activity shows pairs of anonymous responses, and the student chooses the stronger one and gives a reason. Only after that do the results open. Everybody who wants to read has contributed first.

### What students get

- The reasons peers gave when they compared the student's response
- A calibration check that puts the student's own confidence next to the view of the peers
- The responses of the cohort, sorted by rank, discussion or disagreement, with upvotes and questions to the author
- A study pack for exam revision with the strongest answers and the best reasons, as a page or PDF

### What teachers get

- Three presets: a 10-minute exit ticket, a weekly seminar synthesis, and a critique of code or proofs
- A grade from three parts whose weights you set: submitting, comparing, and the position in the ranking
- A report with progress, position, confidence, writing time, reading time and every single choice, with download
- A reliability figure for the ranking. It tells you whether the order is stable enough to count towards a grade
- Instructor picks, hiding of responses, and reports from students about a response

### A guided mode for schools

The K-12 mode replaces long written reasons with sentence starters. Pupils see the five strongest answers of the class and no low rank of their own. An optional countdown keeps the task short, and at the end pupils can improve their first answer. A list of blocked words is checked before a text is saved.

### Fair by design

Pairs are drawn on the server, so that every response gets a similar number of comparisons. A pair has to be open for a minimum time, a reason is required, and repeated reasons are refused. If someone chooses against the rest of the cohort most of the time, their choices count less.

### One complete edition

Everything described here is part of the plugin. It is free under the GPL, has no fee per student and no limit on courses or participants. It runs on your own Moodle site: no other account, no external server, no AI service.

### Quick start

1. Install the plugin and complete the upgrade. Cron has to run, because a task calculates ratings and grades.
2. In a course, add the activity PeerCheck and choose a preset.
3. Describe the task. Set the date for responses earlier than the end of the activity, so that there is time to compare.
4. Choose the number of pairs. Three to five are common.
5. Follow the progress in the report and mark good examples as instructor picks.

### Permissions

By default, students write and compare. Teachers, also without editing rights, see the report, pick and hide responses, delete questions and start a new calculation. Editing teachers and managers add the activity. With separate groups, students compare within their group, and teachers without access to all groups see only their own groups.

### Privacy and GDPR

Students see pseudonyms, teachers see names. The Moodle Privacy API is implemented with export and deletion. When a person is deleted, their response, reasons and messages are removed, and their bare choices stay without a name so that the results of others do not change.

The report shows the writing time and how often a student pasted a longer text. Students are told so before they write, and the pasted text is not recorded. The plugin sends no data to other servers.

### Limits

- The first students wait until at least two other responses are there.
- Responses are text with Markdown, LaTeX and code. Files cannot be attached.
- With three pairs per student a response is compared about six times. That is enough for feedback and a rough order. Use more pairs if the ranking has a large weight in the grade.
- The Moodle App opens the activity in the browser.

## Tags

peer assessment, peer review, peer feedback, comparative judgement, self-assessment, formative assessment, exit ticket, higher education

## Links

- Source code: https://github.com/Fliega/moodle-mod_peercheck
- Documentation: https://github.com/Fliega/moodle-mod_peercheck#readme
- Issue tracker: https://github.com/Fliega/moodle-mod_peercheck/issues

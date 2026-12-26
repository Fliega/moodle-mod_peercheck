# Changelog

## 1.0.2

- A learner whose session had ended lost the text written since the last draft without a warning, because Moodle opened the
  login page. The browser now asks before the page is left, also for a reason or a revision that was not submitted yet.
- The study pack as PDF showed boxes instead of Arabic, Thai, Tamil and some other scripts. Together with an emoji the download
  could stop with an error. These letters are printed now, and the font of `$CFG->pdfexportfont` is used if the site has set one.
- A question for the comparison such as "Who explains p<0.05 better?" was cut at the sign "<" when a teacher saved the
  settings. Enter such a question again.

## 1.0.1

- The unit tests also run on PHP 8.1. Nothing changes for users.

## 1.0.0

First release.

- Writing with drafts, word limits, Markdown, LaTeX and code
- Comparison of anonymous pairs with written reasons, minimum reading time and a check for copied reasons
- Ranking with Elo updates and a Bradley-Terry calculation, weighted by the agreement of each person with the cohort
- Calibration check, feedback from peers, responses of the cohort, upvotes and questions to the author
- K-12 guided mode with sentence starters, time limit, blocked words and a revision at the end
- Study pack as a page and PDF
- Report, instructor picks, hiding of responses, reports from learners
- Grades from three weighted parts, activity completion, separate groups, calendar, course reset
- Privacy API, backup and restore

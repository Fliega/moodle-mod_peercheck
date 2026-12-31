# Listing for the Moodle Marketplace

## Name

PeerCheck: peer assessment by comparison

## Short summary

Peer assessment activity for Moodle: students write an answer, compare pairs of anonymous answers and give reasons. The result is peer feedback, a ranking and, if you want, a grade. Comparative judgement, Moodle 4.5 to 5.3.

## Description

Try this with a colleague. Take one student answer and give it a mark out of ten, each of you alone. You will probably not agree. Now take two answers and ask which one is stronger. That is much easier, and it is easier for students too.

PeerCheck is a Moodle activity for peer assessment that asks only this second question. Each student writes a short answer. Then they see a few pairs of answers from the others, without names, choose the stronger one and write why. Afterwards the authors read these reasons.

**What a student gets out of it**

Before submitting, students say how strong they think their own answer is. Later they see this beside the view of the others. Somebody who said 80% and lands at 40% has something to think about, and the reasons say where to begin.

At the end, the strongest answers, the ones you picked and the best reasons become a study pack, as a page or PDF.

**A class of 30, in numbers**

Everybody compares three pairs. That makes 90 comparisons with two answers each, so every answer is looked at about six times. This is good for feedback. For a ranking it is a rough order and no more.

The grade has three parts: 40% for the answer, 40% for comparing and 20% for the place in the ranking. A student who wrote an answer, compared all three pairs and stands at 60 out of 100 in the ranking gets 40 + 40 + 12, so 92%. With only two of the three pairs it would be about 79%. You can change these weights. If the ranking should count for more, let everybody compare more pairs, and look at the reliability in the report before you trust the order.

**But they will just click**

Some will try. A pair has to be open for 15 seconds before a choice counts, and the server measures this. A reason is required, and the same reason twice is refused. If somebody decides against everybody else most of the time, their choices count less.

**For younger students**

There is a guided mode for schools. Pupils finish a sentence instead of writing a long reason. They see only the five strongest answers and never a low place of their own, and at the end they have a few minutes to improve what they wrote. The administrator can add words that are not allowed.

**Plan the two dates**

A student can start comparing only when at least two others have submitted. So set "Responses due" some days before the activity closes. If you forget this, the last ones to write have nobody left to compare them.

**What does not work**

Answers are text, with formulas and code if you like, but without files or pictures. The order appears once five answers have been compared. In the Moodle app the activity opens in the browser. I have tried it with 300 test students in Chrome, not in Firefox or Safari and not with a screen reader.

**Getting it ready**

Install the plugin and make sure that cron runs, because it calculates the ranking and the grades. PeerCheck needs no companion plugin. Add the activity to a course and begin with one of the three presets: an exit ticket of ten minutes, a weekly seminar text, or a critique of code or proofs.

**Who knows whose answer it is?**

The teacher does, the other students do not. The report also shows how long somebody wrote and how often they pasted a longer text at once, but not what they pasted. Students are told so before they write. Take it as a hint and not as proof.

Nothing is sent to another server, and no AI is involved. When a person is deleted through the Privacy API, their answer and reasons go. Their bare choices stay without a name, so that the results of the others do not change.

## Pictures

The first picture is the header drawing of the README as a still PNG. The others are screenshots of a running Moodle, in this order:

1. PeerCheck. Why is the sky blue, and which of two answers is stronger? A learner chooses answer B and says why. From many such choices comes a ranking under pseudonyms, with B in third place.
2. A learner compares two anonymous answers to the same question, chooses the stronger one and writes down the reason.
3. The result for the learner: how sure they were compared with the view of the others, and the reasons classmates gave for preferring the answer.
4. The overview for teachers: 55 of 60 answers, 270 comparisons, how reliable the order is, and the answers ranked by the class.
5. The study pack for exam preparation: the strongest answers with the reasons why others preferred them, to print or download.

## Tags

peer assessment, peer review, peer feedback, comparative judgement, self-assessment, formative assessment, exit ticket, higher education

## Links

- Source code: https://github.com/Fliega/moodle-mod_peercheck
- Documentation: https://github.com/Fliega/moodle-mod_peercheck#readme
- Issue tracker: https://github.com/Fliega/moodle-mod_peercheck/issues

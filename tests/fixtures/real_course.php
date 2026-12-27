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
 * Fills a new course with learners, responses and votes, for the real test in docs/TEST_PLAN.md.
 *
 * Only for test sites: it runs with developer debugging alone. Example:
 * php mod/peercheck/tests/fixtures/real_course.php --learners=60 --password=...
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');

[$options] = cli_get_params(['learners' => 60, 'password' => '', 'help' => false], ['h' => 'help']);
if ($options['help']) {
    cli_writeln('Options: --learners=N (default 60), --password=TEXT for all new accounts (default: random).');
    exit(0);
}
if (!$CFG->debugdeveloper) {
    cli_error('This script creates accounts and works only on a site with developer debugging.');
}

$count = max(12, min(2000, (int) $options['learners']));
$password = $options['password'] !== '' ? $options['password'] : generate_password(20);
$start = microtime(true);
\core\session\manager::set_user(get_admin());
$generator = new testing_data_generator();

$run = 1;
while ($DB->record_exists('course', ['shortname' => "PEER{$run}"])) {
    $run++;
}
$course = $generator->create_course([
    'shortname' => "PEER{$run}",
    'fullname' => 'Statistics A & B',
    'numsections' => 1,
    'enablecompletion' => 1,
]);
$groups = [];
for ($i = 1; $i <= 6; $i++) {
    $groups[$i] = $generator->create_group(['courseid' => $course->id, 'name' => "Seminar {$i}"])->id;
}

$create = function (
    string $name,
    string $first,
    string $last,
    string $role,
    array $groupids
) use (
    $generator,
    $course,
    $password,
    $run
): \stdClass {
    $user = $generator->create_user([
        'username' => "peer{$run}{$name}",
        'firstname' => $first,
        'lastname' => $last,
        'email' => "peer{$run}{$name}@example.com",
        'password' => $password,
    ]);
    $generator->enrol_user($user->id, $course->id, $role);
    foreach ($groupids as $groupid) {
        $generator->create_group_member(['groupid' => $groupid, 'userid' => $user->id]);
    }
    return $user;
};
$create('teacher', 'Tara', 'Teacher', 'editingteacher', []);
$create('tutor', 'Tom', 'Tutor', 'teacher', [$groups[1]]);
$create('nogroup', 'Nora', 'Tutor', 'teacher', []);
$learners = [];
for ($i = 1; $i <= $count; $i++) {
    $last = $i % 50 ? sprintf('Learner %03d', $i) : "O'Neil & Sons";
    $learners[$i] = $create((string) $i, "Pia{$i}", $last, 'student', [$groups[($i - 1) % 6 + 1]]);
}

$common = [
    'course' => $course->id,
    'section' => 1,
    'requiredpairs' => 3,
    'grade' => 100,
    'completion' => COMPLETION_TRACKING_AUTOMATIC,
    'completionsubmitandreview' => 1,
    'intro' => 'Is p<0.05 enough to believe a result? Explain it to a friend.',
];
$activities = [
    'open to all' => $common + ['name' => 'Exit question', 'classmode' => 'highered'],
    'separate groups' => $common + ['name' => 'Seminar question', 'classmode' => 'highered', 'groupmode' => SEPARATEGROUPS],
    'mode for schools' => $common + ['name' => 'Class question', 'classmode' => 'k12', 'timelimit' => 600, 'revisiontime' => 180],
];

$texts = [
    "A small **p-value** says that the data would be rare without an effect.\n\n- It is not the size of the effect\n- "
        . "It is not the chance to be right",
    'With p<0.05 one test in twenty shows an effect that is not there; test A & B again before you believe it.',
    "The formula \\(z = \\frac{x - \\mu}{\\sigma}\\) compares the result with chance.\n\n"
        . "\x60\x60\x60\nif (p < 0.05) { again(); }\n\x60\x60\x60",
    str_repeat('A single study is only one look at the world, so others have to repeat it. ', 25),
    'النتيجة الواحدة لا تكفي. Größe, Ελληνικά, Кириллица, 細胞 😀',
];
$reasons = [
    'This one names what the number does not say, which is the point of the question.',
    'It gives an example with real figures, so I could follow each step to the end.',
    'The other answer is shorter but leaves out why a study has to be repeated.',
    'Clear order: first the claim, then the reason, then a limit such as p<0.05 & size.',
];
$dwell = get_config('mod_peercheck', 'mindwell');
set_config('mindwell', 0, 'mod_peercheck');
$votes = 0;
foreach ($activities as $label => $record) {
    $module = $generator->create_module('peercheck', $record);
    $activities[$label] = $module->cmid;
    $activity = \mod_peercheck\local\activity::from_cmid((int) $module->cmid);
    // The last learner is absent, the one before leaves a draft.
    foreach ($learners as $i => $learner) {
        $data = (object) [
            'headline' => "Takeaway {$i}: A & B, p<0.05",
            'content' => $texts[$i % count($texts)],
            'confidencepct' => $i * 37 % 101,
            'draftseconds' => 0,
            'pasteflags' => $i % 7 ? 0 : 1,
        ];
        $service = new \mod_peercheck\local\submissions($activity, (int) $learner->id);
        if ($i < $count - 1) {
            $service->submit($data);
        } else if ($i < $count) {
            $service->save_draft($data);
        }
    }
    // Two learners in three compare. The longer number wins most of the time, so that a ranking appears.
    foreach ($learners as $i => $learner) {
        if ($i % 3 === 0 || $i >= $count - 1) {
            continue;
        }
        $service = new \mod_peercheck\local\comparisons($activity, (int) $learner->id);
        for ($k = 0; $k < 3 && $pair = $service->current(); $k++) {
            $better = strcmp($pair->a->headline, $pair->b->headline) > 0 || $i % 10 === 0 ? $pair->a : $pair->b;
            $service->decide((int) $pair->id, (int) $better->id, $reasons[($i + $k) % 4], 'example');
            $votes++;
        }
    }
    (new \mod_peercheck\local\recalculation($activity))->run();
}
if ($dwell === false) {
    unset_config('mindwell', 'mod_peercheck');
} else {
    set_config('mindwell', $dwell, 'mod_peercheck');
}

cli_writeln("Course PEER{$run}: {$CFG->wwwroot}/course/view.php?id={$course->id}");
foreach ($activities as $label => $cmid) {
    cli_writeln("Activity, {$label}: {$CFG->wwwroot}/mod/peercheck/view.php?id={$cmid}");
}
cli_writeln("Accounts: peer{$run}teacher, peer{$run}tutor (Seminar 1), peer{$run}nogroup, peer{$run}1 to peer{$run}{$count}");
cli_writeln("{$count} learners, {$votes} votes, " . round(microtime(true) - $start, 1) . ' seconds');

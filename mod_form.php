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

use mod_peercheck\local\presets;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Settings of the activity.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_peercheck_mod_form extends \moodleform_mod {
    /**
     * Fields of the form.
     */
    protected function definition(): void {
        global $CFG, $OUTPUT, $PAGE;
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $cards = presets::export((string) ($this->current->preset ?? ''));
        $mform->addElement('html', $OUTPUT->render_from_template('mod_peercheck/presets', $cards));
        $PAGE->requires->js_call_amd('mod_peercheck/presets', 'init');
        $mform->addElement('hidden', 'preset', '');
        $mform->setType('preset', PARAM_ALPHA);

        $mform->addElement('text', 'name', get_string('name'), ['size' => 64]);
        $mform->setType('name', empty($CFG->formatstringstriptags) ? PARAM_CLEANHTML : PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->standard_intro_elements(get_string('task', 'mod_peercheck'));

        $modes = [
            presets::HIGHERED => get_string('mode_highered', 'mod_peercheck'),
            presets::K12 => get_string('mode_k12', 'mod_peercheck'),
        ];
        $mform->addElement('select', 'classmode', get_string('classmode', 'mod_peercheck'), $modes);
        $mform->addHelpButton('classmode', 'classmode', 'mod_peercheck');

        $this->timing();
        $this->response();
        $this->grading();
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Dates.
     */
    private function timing(): void {
        $mform = $this->_form;
        $mform->addElement('header', 'timing', get_string('timing', 'form'));
        foreach (['timeopen', 'timesubmitclose', 'timeclose'] as $field) {
            $mform->addElement('date_time_selector', $field, get_string($field, 'mod_peercheck'), ['optional' => true]);
            $mform->addHelpButton($field, $field, 'mod_peercheck');
        }
    }

    /**
     * Response, comparisons and time limits.
     */
    private function response(): void {
        $mform = $this->_form;
        $mform->addElement('header', 'responsehdr', get_string('responsehdr', 'mod_peercheck'));
        $numbers = array_combine(range(1, 10), range(1, 10));
        $mform->addElement('select', 'requiredpairs', get_string('requiredpairs', 'mod_peercheck'), $numbers);
        $mform->setDefault('requiredpairs', 3);
        $mform->addHelpButton('requiredpairs', 'requiredpairs', 'mod_peercheck');

        $size = ['size' => 64, 'maxlength' => 255];
        $mform->addElement('text', 'compareprompt', get_string('compareprompt', 'mod_peercheck'), $size);
        // Templates escape the text. A stricter type would cut a question such as "Who explains p<0.05 better?".
        $mform->setType('compareprompt', PARAM_RAW_TRIMMED);
        $mform->addRule('compareprompt', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('compareprompt', 'compareprompt', 'mod_peercheck');

        foreach (['minwords', 'maxwords'] as $field) {
            $mform->addElement('text', $field, get_string($field, 'mod_peercheck'), ['size' => 6]);
            $mform->setType($field, PARAM_INT);
            $mform->setDefault($field, 0);
        }
        $mform->addHelpButton('maxwords', 'maxwords', 'mod_peercheck');

        $limits = [0 => get_string('nolimit', 'mod_peercheck')];
        foreach ([5, 10, 15, 20, 30, 45, 60] as $minutes) {
            $limits[$minutes * MINSECS] = get_string('numminutes', 'core', $minutes);
        }
        $mform->addElement('select', 'timelimit', get_string('timelimit', 'mod_peercheck'), $limits);
        $mform->addHelpButton('timelimit', 'timelimit', 'mod_peercheck');
        $mform->hideIf('timelimit', 'classmode', 'neq', presets::K12);

        $revision = [0 => get_string('norevision', 'mod_peercheck')];
        foreach ([2, 3, 5, 10] as $minutes) {
            $revision[$minutes * MINSECS] = get_string('numminutes', 'core', $minutes);
        }
        $mform->addElement('select', 'revisiontime', get_string('revisiontime', 'mod_peercheck'), $revision);
        $mform->setDefault('revisiontime', 180);
        $mform->addHelpButton('revisiontime', 'revisiontime', 'mod_peercheck');
        $mform->hideIf('revisiontime', 'classmode', 'neq', presets::K12);
    }

    /**
     * Grade and its three parts.
     */
    private function grading(): void {
        $this->standard_grading_coursemodule_elements();
        $mform = $this->_form;
        foreach (['weightsub' => 40, 'weightrev' => 40, 'weightqual' => 20] as $field => $default) {
            $mform->addElement('text', $field, get_string($field, 'mod_peercheck'), ['size' => 4]);
            $mform->setType($field, PARAM_INT);
            $mform->setDefault($field, $default);
        }
        $mform->addHelpButton('weightqual', 'weightqual', 'mod_peercheck');
    }

    /**
     * Checks what was entered.
     *
     * @param array $data
     * @param array $files
     * @return string[] Messages by field
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $this->validate_dates($data, $errors);
        $min = (int) $data['minwords'];
        $max = (int) $data['maxwords'];
        if ($min < 0 || $min > 5000) {
            $errors['minwords'] = get_string('error_words', 'mod_peercheck');
        }
        if ($max < 0 || $max > 5000) {
            $errors['maxwords'] = get_string('error_words', 'mod_peercheck');
        } else if ($max && $max < $min) {
            $errors['maxwords'] = get_string('error_maxwords', 'mod_peercheck');
        }
        $weights = [(int) $data['weightsub'], (int) $data['weightrev'], (int) $data['weightqual']];
        if (min($weights) < 0 || array_sum($weights) !== 100) {
            $errors['weightsub'] = get_string('error_weights', 'mod_peercheck');
        }
        return $errors;
    }

    /**
     * The dates have to follow each other.
     *
     * @param array $data
     * @param array $errors Messages by field, extended here
     */
    private function validate_dates(array $data, array &$errors): void {
        $last = 0;
        foreach (['timeopen', 'timesubmitclose', 'timeclose'] as $field) {
            $time = (int) ($data[$field] ?? 0);
            if ($time && $time <= $last) {
                $errors[$field] = get_string('error_dates', 'mod_peercheck');
            }
            $last = $time ?: $last;
        }
    }

    /**
     * Adds the condition for completion.
     *
     * @return string[] Names of the fields
     */
    public function add_completion_rules(): array {
        $field = 'completionsubmitandreview' . $this->get_suffix();
        $this->_form->addElement('advcheckbox', $field, '', get_string('completionsubmitandreview', 'mod_peercheck'));
        $this->_form->addHelpButton($field, 'completionsubmitandreview', 'mod_peercheck');
        return [$field];
    }

    /**
     * Whether the condition is chosen.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data): bool {
        return !empty($data['completionsubmitandreview' . $this->get_suffix()]);
    }
}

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
 * Comparing two responses.
 *
 * @module     mod_peercheck/comparing
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {countdown} from 'mod_peercheck/clock';
import {region} from 'mod_peercheck/server';

/** @type {{waiting: boolean, chip: string}} */
const vote = {waiting: true, chip: ''};

/**
 * Values of the form for the server.
 *
 * @param {HTMLFormElement} form
 * @returns {object}
 */
export const values = (form) => ({
    comparisonid: Number(form.dataset.comparison),
    winnerid: Number(form.elements.winner.value),
    rationale: form.elements.rationale.value,
    chip: vote.chip,
});

/**
 * Allows the vote once everything is there.
 *
 * @param {HTMLFormElement} form
 */
const refresh = (form) => {
    const length = Array.from(form.elements.rationale.value.trim()).length;
    const chars = region('chars', form);
    if (chars) {
        chars.textContent = length;
    }
    const reason = form.dataset.k12 ? vote.chip !== '' : length >= Number(form.dataset.min);
    form.querySelector('[data-mpc="vote"]').disabled = vote.waiting || !form.elements.winner.value || !reason;
    form.querySelectorAll('.mpc-option').forEach((option) => {
        option.classList.toggle('mpc-option-chosen', option.querySelector('input').checked);
    });
};

/**
 * Uses a beginning of a sentence. For universities it goes into the text, for schools it is chosen.
 *
 * @param {HTMLFormElement} form
 * @param {HTMLElement} chip
 */
export const useChip = (form, chip) => {
    const field = form.elements.rationale;
    if (form.dataset.k12) {
        vote.chip = chip.dataset.chip;
        form.querySelectorAll('[data-chip]').forEach((other) => other.setAttribute('aria-pressed', String(other === chip)));
    } else {
        const text = field.value.trimEnd();
        field.value = `${text}${text ? ' ' : ''}${chip.textContent.trim()} `;
        field.focus();
    }
    refresh(form);
};

/**
 * Starts the form.
 *
 * @param {HTMLFormElement} form
 * @param {object} strings
 */
export const init = (form, strings) => {
    vote.chip = '';
    vote.waiting = true;
    form.addEventListener('submit', (e) => e.preventDefault());
    form.addEventListener('input', () => refresh(form));
    form.addEventListener('change', () => refresh(form));
    countdown(Number(form.dataset.wait), (left) => {
        vote.waiting = left > 0;
        region('wait', form).textContent = left ? strings.readfirst.replace('{$a}', left) : '';
        refresh(form);
    });
};

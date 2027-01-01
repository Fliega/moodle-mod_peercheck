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
 * Writing a response: word count, drafts and hints for the teacher.
 *
 * @module     mod_peercheck/drafting
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {countdown, every, format} from 'mod_peercheck/clock';
import {runUnasked} from 'mod_peercheck/request';
import {region, send} from 'mod_peercheck/server';

/** @type {number} Characters from which a paste is counted. */
const LARGE_PASTE = 100;

/** @type {number} Seconds without typing after which the time for writing stops. */
const IDLE = 60;

/** @type {number} Milliseconds between drafts. */
const SAVE_EVERY = 20000;

/** @type {string[]} Errors after which the next draft may get through without any help. */
const UNREACHABLE = ['connectionerror', 'errortimeout'];

const WORDS = /[\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}]|[\p{L}\p{N}][\p{L}\p{M}\p{N}'\u2019_-]*/gu;

/**
 * @type {object} What the page knows about the draft: number of pastes, seconds of writing, time of the last change, whether it
 * has changed, is being sent or was handed in, and whether the slider was used
 */
const draft = {pastes: 0, seconds: 0, touched: 0, dirty: false, sending: false, finished: false, confident: false};

/**
 * Values of the form for the server.
 *
 * @param {HTMLFormElement} form
 * @returns {object}
 */
export const values = (form) => ({
    headline: form.elements.headline.value,
    content: form.elements.content.value,
    confidencepct: draft.confident ? Number(form.elements.confidence.value) : null,
    draftseconds: draft.seconds,
    pasteflags: draft.pastes,
});

/**
 * Shows the number of words.
 *
 * @param {HTMLFormElement} form
 */
const countWords = (form) => {
    const words = (form.elements.content.value.match(WORDS) || []).length;
    const min = Number(form.dataset.min);
    const max = Number(form.dataset.max);
    region('words', form).textContent = words;
    const bar = region('word-bar', form);
    bar.style.width = `${Math.min(100, Math.round(100 * words / (max || min || 1)))}%`;
    bar.classList.toggle('mpc-meter-ok', words >= min && (!max || words <= max));
    bar.classList.toggle('mpc-meter-over', max > 0 && words > max);
};

/**
 * Takes over the position of the slider.
 *
 * @param {HTMLFormElement} form
 */
const setConfidence = (form) => {
    draft.confident = true;
    region('confidence-value', form).textContent = `${form.elements.confidence.value}%`;
};

/**
 * Saves the draft if something has changed.
 *
 * @param {HTMLFormElement} form
 * @param {object} strings
 */
const save = async(form, strings) => {
    if (!draft.dirty || !form.isConnected) {
        return;
    }
    draft.dirty = false;
    draft.sending = true;
    const status = region('saved', form);
    try {
        await send('save_draft', values(form));
        status.textContent = strings.draftsaved;
    } catch (error) {
        // A draft that arrives after the response was handed in is refused, and nothing is lost.
        draft.dirty = !draft.finished;
        status.textContent = UNREACHABLE.includes(error.errorcode) ? strings.draftnotsaved : error.message;
    }
    draft.sending = false;
};

/**
 * Whether the page has text that the server does not know.
 *
 * @returns {boolean}
 */
export const isDirty = () => !draft.finished && (draft.dirty || draft.sending);

/**
 * Forgets the state of the form after it was handed in.
 */
export const finish = () => {
    draft.dirty = false;
    draft.finished = true;
};

/**
 * Starts the form.
 *
 * @param {HTMLFormElement} form
 * @param {object} strings
 */
export const init = (form, strings) => {
    draft.pastes = Number(form.dataset.pastes);
    draft.seconds = Number(form.dataset.seconds);
    draft.confident = form.dataset.confidence === '1';
    draft.dirty = false;
    draft.finished = false;
    draft.touched = 0;
    countWords(form);
    form.addEventListener('submit', (e) => e.preventDefault());
    form.addEventListener('input', (e) => {
        draft.dirty = true;
        draft.touched = Date.now();
        if (e.target.name === 'confidence') {
            setConfidence(form);
        } else {
            countWords(form);
        }
    });
    // A click on the current position confirms it without an input event.
    form.elements.confidence?.addEventListener('click', () => {
        draft.dirty = true;
        setConfidence(form);
    });
    form.addEventListener('paste', (e) => {
        if ((e.clipboardData?.getData('text') || '').length > LARGE_PASTE) {
            draft.pastes++;
        }
    });
    every(() => {
        if (!document.hidden && Date.now() - draft.touched < IDLE * 1000) {
            draft.seconds++;
        }
    }, 1000);
    every(() => runUnasked('draft', () => save(form, strings)), SAVE_EVERY);
    const timer = region('timer', form);
    if (timer) {
        countdown(Number(timer.dataset.left), (left) => {
            timer.textContent = left ? format(left) : strings.timeover;
        });
    }
};

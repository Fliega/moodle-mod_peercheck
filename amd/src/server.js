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
 * Calls to the server, messages and the small question window.
 *
 * @module     mod_peercheck/server
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {call as fetchMany} from 'core/ajax';
import {loadFragment} from 'core/fragment';
import Pending from 'core/pending';
import {replaceNodeContents} from 'core/templates';

/** @type {number} Milliseconds after which a call counts as failed. */
const TIMEOUT = 30000;

/** @type {{cmid: number, contextid: number, root: HTMLElement|null}} */
const page = {cmid: 0, contextid: 0, root: null};

/**
 * Remembers which activity the page shows.
 *
 * @param {number} cmid
 * @param {number} contextid
 * @param {HTMLElement} root
 */
export const setPage = (cmid, contextid, root) => {
    page.cmid = cmid;
    page.contextid = contextid;
    page.root = root;
};

/**
 * Finds an element by its region.
 *
 * @param {string} name Without the prefix
 * @param {HTMLElement} [parent]
 * @returns {HTMLElement|null}
 */
export const region = (name, parent) => (parent || page.root).querySelector(`[data-region="mpc-${name}"]`);

/**
 * Fails when the server does not answer in time.
 *
 * @param {Promise} promise
 * @returns {Promise}
 */
const withLimit = (promise) => {
    let timer = 0;
    const limit = new Promise((resolve, reject) => {
        timer = window.setTimeout(() => reject(new Error('timeout')), TIMEOUT);
    });
    return Promise.race([Promise.resolve(promise), limit]).finally(() => window.clearTimeout(timer));
};

/**
 * Calls a web service of the plugin.
 *
 * @param {string} name Without the prefix
 * @param {object} args Without the course module id
 * @returns {Promise<object>}
 */
export const send = (name, args = {}) => withLimit(
    fetchMany([{methodname: `mod_peercheck_${name}`, args: {cmid: page.cmid, ...args}}])[0]
);

/**
 * Loads a part of the page and puts it into an element.
 *
 * @param {string} name
 * @param {object} args
 * @param {HTMLElement} target
 * @returns {Promise<void>}
 */
export const load = async(name, args, target) => {
    const part = await withLimit(new Promise((resolve, reject) => {
        loadFragment('mod_peercheck', name, page.contextid, args).then((html, js) => resolve({html, js})).catch(reject);
    }));
    replaceNodeContents(target, part.html, part.js);
};

/**
 * Shows a message, in the drawer if it is open.
 *
 * @param {string} text Empty to remove the message
 * @param {boolean} good Whether it is good news
 */
export const say = (text, good = false) => {
    const drawer = region('drawer');
    const target = region(drawer.open ? 'drawer-message' : 'message');
    target.textContent = text;
    target.classList.toggle('mpc-message-good', good);
    if (text) {
        target.scrollIntoView({block: 'center'});
    }
};

/**
 * Runs an action once at a time for each button, and shows its error.
 *
 * @param {HTMLElement|null} button
 * @param {string} fallback Text for errors without one, such as a lost connection
 * @param {Function} action
 * @returns {Promise<void>}
 */
export const run = async(button, fallback, action) => {
    if (button?.disabled) {
        return;
    }
    const pending = new Pending('mod_peercheck/action');
    if (button) {
        button.disabled = true;
    }
    say('');
    try {
        await action();
    } catch (error) {
        say(error?.errorcode && error.message ? error.message : fallback);
    }
    if (button) {
        button.disabled = false;
    }
    pending.resolve();
};

/**
 * Asks before an action, if wanted with a text field.
 *
 * @param {object} question
 * @param {string} question.title
 * @param {string} question.text
 * @param {string} question.yes Label of the button
 * @param {boolean} question.field Whether a reason can be entered
 * @returns {Promise<string|null>} The reason, null if the person cancels
 */
export const ask = ({title, text, yes, field}) => new Promise((resolve) => {
    const dialog = region('ask');
    const input = dialog.querySelector('textarea');
    region('ask-title').textContent = title;
    region('ask-text').textContent = text;
    region('ask-yes').textContent = yes;
    region('ask-field').hidden = !field;
    input.value = '';
    dialog.returnValue = '';
    dialog.addEventListener('close', () => resolve(dialog.returnValue === 'yes' ? input.value : null), {once: true});
    dialog.showModal();
});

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
 * Page of the activity. Changes between writing, comparing and results without loading the page again.
 *
 * @module     mod_peercheck/view
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {countdown, every, format, stopAll} from 'mod_peercheck/clock';
import * as Comparing from 'mod_peercheck/comparing';
import * as Drafting from 'mod_peercheck/drafting';
import {prepare, runUnasked} from 'mod_peercheck/request';
import {ask, load, region, run, say, send, setPage} from 'mod_peercheck/server';
import {getStrings} from 'core/str';

/** @type {number} Milliseconds between two looks for a new pair. */
const LOOK_EVERY = 60000;

const KEYS = [
    'connectionerror', 'draftnotsaved', 'draftsaved', 'flag', 'flag_desc', 'flagged_done', 'hideresponse', 'hideresponse_desc',
    'readfirst', 'timeover',
];

/** @type {object} Texts by key. */
const strings = {};

/**
 * Loads the current state from the server.
 *
 * @param {boolean} quiet Whether the page looks by itself. It then only moves when there is something new.
 */
const showState = async(quiet = false) => {
    const state = region('state');
    await load('state', {}, state);
    start(state);
    if (quiet && region('waiting', state)) {
        return;
    }
    const heading = state.querySelector('h3');
    if (heading) {
        heading.tabIndex = -1;
        heading.focus({preventScroll: true});
    }
    state.scrollIntoView({block: 'start'});
};

/**
 * Loads the frame of the page again. Teachers have figures that only come with the whole page.
 */
const showPage = async() => {
    if (document.querySelector('[data-region="mpc-root"]').dataset.reload) {
        window.location.reload();
    } else {
        await showState();
    }
};

/**
 * Starts the timer of a revision.
 *
 * @param {HTMLElement} revision
 */
const startRevision = (revision) => {
    const timer = region('timer', revision);
    if (!timer) {
        return;
    }
    let ended = false;
    countdown(Number(timer.dataset.left), (left) => {
        timer.textContent = format(left);
        if (!left && !ended) {
            ended = true;
            runUnasked('revision', () => actions.saverevision(null));
        }
    });
};

/**
 * Starts everything the current state needs.
 *
 * @param {HTMLElement} state
 */
const start = (state) => {
    stopAll();
    const draft = region('draft', state);
    const deck = region('deck', state);
    const revision = region('revision', state);
    if (draft) {
        Drafting.init(draft, strings);
    }
    state.querySelectorAll('[data-mpc][disabled]').forEach((button) => {
        button.disabled = false;
    });
    if (deck) {
        Comparing.init(deck, strings);
    }
    if (revision) {
        startRevision(revision);
    }
    if (region('waiting', state)) {
        every(async() => {
            if (document.hidden) {
                return;
            }
            try {
                await showState(true);
            } catch (error) {
                // A lost connection may be back at the next look. An ended session needs the person.
                if (error.errorcode === 'errorsession') {
                    say(error.message);
                }
            }
        }, LOOK_EVERY);
    }
};

/**
 * Shows one response in the drawer.
 *
 * @param {string|number} token
 */
const openDrawer = async(token) => {
    const drawer = region('drawer');
    await load('response', {token}, region('drawer-content'));
    if (!drawer.open) {
        // The message about the response that was shown before.
        region('drawer-message').textContent = '';
        drawer.showModal();
    }
};

/**
 * Shows one page of the feed.
 *
 * @param {string} sort
 */
const showFeed = async(sort) => {
    const feed = region('feed');
    await load('feed', {sort, page: 0}, feed);
    feed.querySelector(`[data-sort="${sort}"]`)?.focus();
};

/**
 * Updates all upvote buttons of a response.
 *
 * @param {string} id
 * @param {{upvoted: boolean, count: number}} result
 */
const updateVotes = (id, result) => {
    document.querySelectorAll(`[data-mpc="upvote"][data-id="${id}"]`).forEach((button) => {
        button.setAttribute('aria-pressed', String(result.upvoted));
        region('count', button).textContent = result.count;
    });
};

/**
 * Response shown in the drawer.
 *
 * @returns {string}
 */
const current = () => region('drawer-content').querySelector('[data-response]').dataset.response;

/** What each button does, by the value of data-mpc. */
const actions = {
    start: (button) => run(button, strings.connectionerror, async() => {
        await send('start_response');
        await showState();
    }),
    reload: (button) => run(button, strings.connectionerror, () => showState()),
    submit: (button) => run(button, strings.connectionerror, async() => {
        await send('submit_response', Drafting.values(button.closest('form')));
        Drafting.finish();
        await showState();
    }),
    vote: (button) => run(button, strings.connectionerror, async() => {
        await send('submit_comparison', Comparing.values(button.closest('form')));
        await showState();
    }),
    revise: (button) => run(button, strings.connectionerror, async() => {
        await send('start_revision');
        await showState();
    }),
    saverevision: (button) => run(button, strings.connectionerror, async() => {
        const field = document.getElementById('mpc-revision');
        if (field) {
            await send('save_revision', {content: field.value});
        }
        await showState();
    }),
    recalculate: (button) => run(button, strings.connectionerror, async() => {
        await send('recalculate');
        window.location.reload();
    }),
    chip: async(button) => Comparing.useChip(button.closest('form'), button),
    close: async() => region('drawer').close(),
    open: (button) => run(button, strings.connectionerror, () => openDrawer(button.dataset.id)),
    sort: (button) => run(button, strings.connectionerror, () => showFeed(button.dataset.sort)),
    more: (button) => run(button, strings.connectionerror, async() => {
        const {sort, page} = button.dataset;
        const place = document.createElement('div');
        await load('feed', {sort, page}, place);
        region('more').replaceWith(place);
        place.querySelector('[data-mpc="open"]')?.focus();
    }),
    upvote: (button) => run(button, strings.connectionerror, async() => {
        updateVotes(button.dataset.id, await send('toggle_upvote', {token: button.dataset.id}));
    }),
    flag: async(button) => {
        const reason = await ask({title: strings.flag, text: strings.flag_desc, yes: strings.flag, field: true});
        if (reason === null) {
            return;
        }
        await run(button, strings.connectionerror, async() => {
            await send('flag_response', {token: button.dataset.id, reason});
            say(strings.flagged_done, true);
        });
    },
    write: (button) => run(button, strings.connectionerror, async() => {
        const content = document.getElementById(button.dataset.field).value;
        await send('add_message', {token: current(), parentid: button.dataset.parent, content});
        await openDrawer(current());
    }),
    deletemessage: (button) => run(button, strings.connectionerror, async() => {
        await send('delete_message', {interactionid: button.dataset.id});
        await openDrawer(current());
    }),
    moderate: async(button) => {
        const {id, action} = button.dataset;
        if (action === 'hide') {
            const text = strings.hideresponse_desc;
            const answer = await ask({title: strings.hideresponse, text, yes: strings.hideresponse, field: false});
            if (answer === null) {
                return;
            }
        }
        await run(button, strings.connectionerror, async() => {
            await send('moderate_response', {token: id, action});
            region('drawer').close();
            await showPage();
        });
    },
};

/**
 * Starts the page.
 *
 * @param {number} cmid
 * @param {number} contextid
 */
export const init = async(cmid, contextid) => {
    const root = document.querySelector('[data-region="mpc-root"]');
    setPage(cmid, contextid, root);
    // The number of seconds is filled in later.
    const requests = KEYS.map((key) => ({key, component: 'mod_peercheck', param: key === 'readfirst' ? '{$a}' : null}));
    const [texts] = await Promise.all([getStrings(requests), prepare()]);
    KEYS.forEach((key, i) => {
        strings[key] = texts[i];
    });
    root.addEventListener('click', (e) => {
        const button = e.target.closest('[data-mpc]');
        if (button) {
            actions[button.dataset.mpc]?.(button);
        } else if (e.target === region('drawer')) {
            // A click beside the drawer closes it.
            region('drawer').close();
        }
    });
    window.addEventListener('beforeunload', (e) => {
        const texts = Array.from(document.querySelectorAll('#mpc-rationale, #mpc-revision'));
        if (Drafting.isDirty() || texts.some((field) => field.value !== field.defaultValue)) {
            e.preventDefault();
        }
    });
    start(region('state'));
};

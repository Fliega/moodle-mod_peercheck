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
 * The page of a learner in the browser: writing, comparing, waiting and reading, with a server that works, refuses, keeps silent
 * or has logged the person out.
 *
 * @module     mod_peercheck/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {load, modules, page, refusal, seen, send, server, settle, template, text, type} from './kit/moodle.mjs';

const STEPS = {steps: [], progress: '', alias: 'Stoic Kepler', k12: false};
const DRAFT = {...STEPS, headline: '', content: '', confidence: 50, confidenceset: false, pasteflags: 0, draftseconds: 0, maxheadline: 140,
    maxcontent: 20000, minwords: 3, maxwords: 6, wordrule: '', timed: false, pairs: 3};
const PAIR = {...STEPS, comparisonid: 5, prompt: 'Who explains p<0.05 & n>30 better?', minrationale: 40, maxrationale: 1000, wait: 0,
    counter: 'Pair 1 of 3', percent: 0, chips: [{chip: 'evidence', label: 'It shows clearer evidence, because'}, {chip: 'clear', label: 'It is clearer, because'}],
    responses: [{id: 901, letter: 'A', headline: 'First', content: '<p>One</p>'}, {id: 902, letter: 'B', headline: 'Second', content: '<p>Two</p>'}]};
const WAITING = {...STEPS, title: 'Waiting for others', text: '', waiting: true};
const CARD = {id: 901, alias: 'Calm Curie', top: '', pick: false, own: false, headline: 'A & B <img src=x onerror=alert(1)>', preview: '', upvotes: 2,
    upvoted: false, canupvote: true};
const RESPONSE = {...CARD, content: '<p>Text</p>', discussion: true, questions: [], hasquestions: false, canask: true, canflag: true, maxlength: 300,
    moderate: false, hidden: false, flags: [], hasflags: false, revised: '', reasons: [], hasreasons: false};

const $ = (selector) => document.querySelector(selector);
const press = (name) => $(`[data-mpc="${name}"]`).click();
const region = (name) => $(`[data-region="mpc-${name}"]`);
const message = () => region('message').textContent;
const service = (name) => server.named(`mod_peercheck_${name}`);
/** Whether the browser would ask before the page is left. */
const asks = () => !window.dispatchEvent(new window.Event('beforeunload', {cancelable: true}));

/** Parts of the page by name. Tests change the state to what the server would show next. */
const parts = {};
const fragments = ({callback, args}) => {
    const given = Object.fromEntries(args.map(({name, value}) => [name, value]));
    return {html: typeof parts[callback] === 'function' ? parts[callback](given) : parts[callback], javascript: ''};
};

/** Opens the page with one state. */
const open = async(name, context) => {
    page(template('view', {content: template(name, context)}), {url: 'https://moodle.test/mod/peercheck/view.php?id=7'});
    Object.assign(stubsOfMoodle('core/config'), {sesskey: 'key', userId: 3});
    // Timers of a page that is left open must not keep the tests running.
    window.setInterval = (...all) => {
        const timer = setInterval(...all);
        timer.unref?.();
        return timer;
    };
    server.answers({'core_get_fragment': fragments});
    parts.state = template('notice', WAITING);
    await (await load('view')).init(7, 70);
    await settle();
};
/** Fills in the form for a response. */
const write = () => {
    type($('#mpc-headline'), 'Sleep helps');
    type($('#mpc-content'), 'Three studies show p<0.05');
    $('#mpc-confidence').click();
};
/** Fills in the form for a choice. */
const decide = () => {
    $('#mpc-choice-B').checked = true;
    send($('#mpc-choice-B'), 'change');
    type($('#mpc-rationale'), 'It names the source and explains why n<30 is not enough.');
};

test('all modules load', async() => {
    page();
    await Promise.all(modules().map(load));
    assert.ok(modules().includes('request'));
});

test('words are counted and the limits are shown while somebody types', async() => {
    await open('drafting', DRAFT);
    type($('#mpc-content'), 'don\'t count 30 %');
    assert.equal(region('words').textContent, '3');
    assert.ok(region('word-bar').classList.contains('mpc-meter-ok'));
    type($('#mpc-content'), 'one two three four five six seven');
    assert.ok(region('word-bar').classList.contains('mpc-meter-over'));
    type($('#mpc-content'), '\u5149\u5408 \u0636\u0648\u0621');
    assert.equal(region('words').textContent, '3', 'Two Chinese signs and an Arabic word');
});

test('a response is sent as typed, once for a double click, and the next step follows', async() => {
    await open('drafting', DRAFT);
    server.answers({mod_peercheck_submit_response: {done: true}});
    write();
    assert.ok(asks(), 'The text is not stored yet');
    press('submit');
    press('submit');
    await settle();
    assert.equal(service('submit_response').length, 1);
    assert.deepEqual(service('submit_response')[0].args,
        {cmid: 7, headline: 'Sleep helps', content: 'Three studies show p<0.05', confidencepct: 50, draftseconds: 0, pasteflags: 0});
    assert.ok(region('waiting'));
    assert.ok(!asks());
});

test('the slider counts only after somebody has used it', async() => {
    await open('drafting', DRAFT);
    server.answers({mod_peercheck_submit_response: () => {
        throw refusal('error_confidence', text('error_confidence'));
    }});
    press('submit');
    await settle();
    assert.equal(service('submit_response')[0].args.confidencepct, null);
    assert.equal(message(), text('error_confidence'));
    assert.ok(!$('[data-mpc="submit"]').disabled, 'It can be tried again');
});

const STATES = {refused: 'connectionerror', down: 'connectionerror', garbage: 'connectionerror', loggedout: 'errorsession'};
for (const [state, key] of Object.entries(STATES)) {
    test(`text stays and the person reads what to do: server "${state}"`, async() => {
        await open('drafting', DRAFT);
        write();
        server.state = state;
        press('submit');
        await settle();
        assert.equal(message(), text(key));
        assert.equal($('#mpc-content').value, 'Three studies show p<0.05');
        assert.ok(asks());
        assert.deepEqual([seen.signin, seen.went, seen.pending], [[], [], []], 'Nobody is sent to the login page');
    });
}

test('a server that never answers does not block the form', async(t) => {
    await open('comparing', PAIR);
    decide();
    t.mock.timers.enable({apis: ['setTimeout']});
    server.state = 'hanging';
    press('vote');
    await settle();
    assert.ok($('[data-mpc="vote"]').disabled);
    t.mock.timers.tick(31000);
    await settle();
    assert.equal(message(), text('errortimeout'));
    assert.ok(!$('[data-mpc="vote"]').disabled);
    assert.ok(asks());
});

test('drafts are saved every 20 seconds, and only after a change', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date']});
    await open('drafting', DRAFT);
    server.answers({mod_peercheck_save_draft: {done: true}});
    t.mock.timers.tick(20000);
    await settle();
    assert.equal(service('save_draft').length, 0);
    type($('#mpc-content'), 'n<30');
    t.mock.timers.tick(20000);
    await settle();
    assert.equal(service('save_draft')[0].args.content, 'n<30');
    assert.equal(region('saved').textContent, text('draftsaved'));
    assert.ok(!asks());
    t.mock.timers.tick(40000);
    await settle();
    assert.equal(service('save_draft').length, 1);
});

test('after a login in another tab the draft is sent again, but not for somebody else', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date']});
    await open('drafting', DRAFT);
    let user = 4;
    const used = [];
    const fetch = window.fetch;
    // The server knows a new session and refuses the old key.
    const answer = (address, options) => {
        if (!String(address).includes('service.php')) {
            return {text: async() => `<script>M.cfg = {"sesskey":"new${user}","userId":${user}};</script>`};
        }
        const key = /sesskey=(\w+)/.exec(address)[1];
        used.push(key);
        return key === 'new3' ? fetch(address, options)
            : {json: async() => ({error: 'Wrong key', errorcode: 'invalidsesskey'})};
    };
    window.fetch = async(address, options) => answer(address, options);
    server.answers({mod_peercheck_save_draft: {done: true}});
    type($('#mpc-content'), 'Written by user 3');
    t.mock.timers.tick(20000);
    await settle();
    assert.equal(region('saved').textContent, text('errorsession'));
    assert.deepEqual(used, ['key'], 'Nothing is sent in the name of the next person');
    user = 3;
    t.mock.timers.tick(20000);
    await settle();
    assert.deepEqual(used, ['key', 'key', 'new3']);
    assert.equal(region('saved').textContent, text('draftsaved'));
});

test('after the end of the login a tab in the background is silent until the person comes back', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date']});
    await open('drafting', DRAFT);
    const show = (state) => {
        document.visibilityState = state;
        document.dispatchEvent(new window.Event('visibilitychange'));
    };
    server.answers({mod_peercheck_save_draft: {done: true}});
    type($('#mpc-content'), 'In the background');
    show('hidden');
    for (const state of ['refused', 'refused', 'loggedout']) {
        server.state = state;
        t.mock.timers.tick(20000);
        await settle();
    }
    assert.equal(service('save_draft').length, 3, 'A lost connection is tried again');
    const before = server.requests.length;
    t.mock.timers.tick(20000);
    await settle();
    t.mock.timers.tick(20000);
    await settle();
    assert.equal(server.requests.length, before);
    server.state = 'ok';
    show('visible');
    await settle();
    assert.equal(server.requests.length, before + 1);
    assert.equal(region('saved').textContent, text('draftsaved'));
});

test('two requests that fail together after a new login are both repeated', async() => {
    await open('drafting', DRAFT);
    const {request} = await load('request');
    const fetch = window.fetch;
    window.fetch = async(address, options) => {
        if (!String(address).includes('service.php')) {
            return {text: async() => '<script>M.cfg = {"sesskey":"new","userId":3};</script>'};
        }
        return String(address).includes('sesskey=new') ? fetch(address, options)
            : {json: async() => ({error: 'Wrong key', errorcode: 'invalidsesskey'})};
    };
    server.answers({mod_peercheck_one: 1, mod_peercheck_two: 2});
    assert.deepEqual(await Promise.all([request('mod_peercheck_one', {}), request('mod_peercheck_two', {})]), [1, 2]);
});

test('a draft that arrives after the response was handed in does not hold the page', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date']});
    await open('drafting', DRAFT);
    let refuse = null;
    server.answers({
        mod_peercheck_save_draft: () => new Promise((resolve, reject) => {
            refuse = () => reject(refusal('error_submitted', text('error_submitted')));
        }),
        mod_peercheck_submit_response: {done: true},
    });
    write();
    t.mock.timers.tick(20000);
    await settle();
    press('submit');
    await settle();
    refuse();
    await settle();
    assert.ok(region('waiting'));
    assert.ok(!asks(), 'Everything is stored');
});

test('a draft is refused after the end, and the page says so', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date']});
    await open('drafting', DRAFT);
    server.answers({mod_peercheck_save_draft: () => {
        throw refusal('error_closed', text('error_closed'));
    }});
    type($('#mpc-content'), 'Too late');
    t.mock.timers.tick(20000);
    await settle();
    assert.equal(region('saved').textContent, text('error_closed'));
    assert.ok(asks());
});

test('a choice needs the time for reading, a response and a reason', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date']});
    await open('comparing', {...PAIR, wait: 15});
    const button = $('[data-mpc="vote"]');
    decide();
    assert.ok(button.disabled);
    assert.match(region('wait').textContent, /15/);
    for (let second = 0; second < 15; second++) {
        t.mock.timers.tick(1000);
    }
    assert.equal(region('wait').textContent, '');
    assert.ok(!button.disabled);
    type($('#mpc-rationale'), 'x'.repeat(39) + '      ');
    assert.ok(button.disabled, 'Spaces at the end do not count');
    assert.equal(region('chars').textContent, '39');
    type($('#mpc-rationale'), '\u{1F600}'.repeat(40));
    assert.equal(region('chars').textContent, '40', 'Counted like on the server');
});

test('a choice is sent with the number of the pair, once for a double click', async() => {
    await open('comparing', PAIR);
    server.answers({mod_peercheck_submit_comparison: {done: true}});
    decide();
    press('vote');
    press('vote');
    await settle();
    assert.deepEqual(service('submit_comparison').map(({args}) => args), [{cmid: 7, comparisonid: 5, winner: 902,
        rationale: 'It names the source and explains why n<30 is not enough.', chip: ''}]);
    assert.ok(!asks());
});

test('universities put the beginning of a sentence into the text, schools choose it', async() => {
    await open('comparing', PAIR);
    type($('#mpc-rationale'), 'Both are good.');
    $('[data-chip="evidence"]').click();
    assert.equal($('#mpc-rationale').value, 'Both are good. It shows clearer evidence, because ');
    await open('comparing', {...PAIR, k12: true});
    server.answers({mod_peercheck_submit_comparison: {done: true}});
    $('#mpc-choice-A').checked = true;
    send($('#mpc-choice-A'), 'change');
    assert.ok($('[data-mpc="vote"]').disabled);
    $('[data-chip="evidence"]').click();
    $('[data-chip="clear"]').click();
    assert.equal($('[data-chip="evidence"]').getAttribute('aria-pressed'), 'false');
    press('vote');
    await settle();
    assert.deepEqual([service('submit_comparison')[0].args.chip, service('submit_comparison')[0].args.rationale], ['clear', '']);
});

test('a page that waits looks every minute without moving, until there is a pair', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date']});
    await open('notice', WAITING);
    let moves = 0;
    region('state').scrollIntoView = () => moves++;
    region('message').scrollIntoView = () => moves++;
    t.mock.timers.tick(60000);
    await settle();
    assert.equal(server.named('core_get_fragment').length, 1);
    assert.equal(moves, 0, 'Somebody may be reading the task');
    assert.ok(document.activeElement !== $('h3'));
    server.state = 'refused';
    t.mock.timers.tick(60000);
    await settle();
    assert.equal(message(), '', 'The next look may work');
    server.state = 'loggedout';
    t.mock.timers.tick(60000);
    await settle();
    t.mock.timers.tick(60000);
    await settle();
    assert.equal(message(), text('errorsession'));
    assert.equal(moves, 1, 'The message moves the page once');
    server.state = 'ok';
    parts.state = template('comparing', PAIR);
    t.mock.timers.tick(60000);
    await settle();
    assert.ok(region('deck'));
    assert.ok(document.activeElement === $('h3'), 'The heading of the new step has the focus');
    const before = server.requests.length;
    t.mock.timers.tick(180000);
    await settle();
    assert.equal(server.requests.length, before, 'It stops looking');
});

test('a question to the author is sent and shown, and its text stays when it fails', async() => {
    await open('insights', {...STEPS, feed: {first: true, cards: [CARD], sorts: []}, ownid: 900});
    assert.equal(document.querySelectorAll('img').length, 0, 'The title is text');
    parts.response = template('response', RESPONSE);
    press('open');
    await settle();
    assert.ok(region('drawer').open);
    type($('#mpc-ask'), 'Why n<30?');
    server.state = 'loggedout';
    $('[data-mpc="write"]').click();
    await settle();
    assert.equal(region('drawer-message').textContent, text('errorsession'));
    assert.equal($('#mpc-ask').value, 'Why n<30?');
    server.state = 'ok';
    server.answers({mod_peercheck_add_message: {done: true}});
    parts.response = template('response', {...RESPONSE, hasquestions: true, questions: [{id: 31, text: 'Why n<30?', reply: false}]});
    $('[data-mpc="write"]').click();
    $('[data-mpc="write"]').click();
    await settle();
    assert.equal(service('add_message').length, 2, 'One failed, one worked');
    assert.equal(service('add_message')[1].args.content, 'Why n<30?');
    assert.match($('.mpc-question').textContent, /Why n<30\?/);
});

test('a message about one response is gone when the next one is opened', async() => {
    await open('insights', {...STEPS, feed: {first: true, cards: [CARD], sorts: []}, ownid: 900});
    parts.response = template('response', RESPONSE);
    server.answers({mod_peercheck_flag_response: {done: true}});
    press('open');
    await settle();
    $('.mpc-drawer [data-mpc="flag"]').click();
    $('#mpc-ask-input').value = 'Names a person';
    region('ask').close('yes');
    await settle();
    assert.equal(service('flag_response')[0].args.reason, 'Names a person');
    assert.equal(region('drawer-message').textContent, text('flagged_done'));
    press('close');
    $(`[data-mpc="open"][data-id="900"]`).click();
    await settle();
    assert.equal(region('drawer-message').textContent, '');
});

test('a cancelled report sends nothing', async() => {
    await open('comparing', PAIR);
    press('flag');
    region('ask').close('');
    await settle();
    assert.equal(server.requests.length, 0);
});

test('an upvote changes every button of the response and goes back to the real number', async() => {
    await open('insights', {...STEPS, feed: {first: true, cards: [CARD], sorts: []}, ownid: 900});
    parts.response = template('response', RESPONSE);
    press('open');
    await settle();
    server.answers({mod_peercheck_toggle_upvote: {upvoted: true, count: 7}});
    press('upvote');
    press('upvote');
    await settle();
    assert.equal(service('toggle_upvote').length, 1);
    const buttons = [...document.querySelectorAll('[data-mpc="upvote"]')];
    assert.deepEqual(buttons.map((button) => [button.getAttribute('aria-pressed'), region('count') && button.querySelector('span:last-child').textContent]),
        [['true', '7'], ['true', '7']]);
});

test('more responses are added below, with the order that was chosen', async() => {
    await open('insights', {...STEPS, feed: {first: true, cards: [CARD], sorts: [], more: true, sort: 'discussed', nextpage: 1}, ownid: 900});
    parts.feed = (args) => template('feed', {first: false, cards: [{...CARD, id: 950, headline: `${args.sort} ${args.page}`}], more: false});
    press('more');
    await settle();
    assert.deepEqual([...document.querySelectorAll('.mpc-card-title')].map((title) => title.textContent), [CARD.headline, 'discussed 1']);
    assert.ok(!region('more'));
});

test('a revision is saved by itself when its time is over', async(t) => {
    t.mock.timers.enable({apis: ['setTimeout', 'setInterval', 'Date']});
    await open('insights', {...STEPS, k12: true, feed: {first: true, cards: [], sorts: []}, ownid: 900,
        revision: {running: true, secondsleft: 30, content: 'Old', canstart: false}});
    server.answers({mod_peercheck_save_revision: {done: true}});
    type($('#mpc-revision'), 'Plants need light, air and water');
    assert.ok(asks());
    for (let second = 0; second < 32; second++) {
        t.mock.timers.tick(1000);
    }
    await settle();
    assert.deepEqual(service('save_revision').map(({args}) => args.content), ['Plants need light, air and water']);
});

test('a preset fills in the form of the teacher', async() => {
    page(`<form><input id="id_minwords" value="0"><input name="preset" value="">${template('presets', {presets: [
        {name: 'seminar', title: 'Seminar', description: '', values: '{"minwords":100,"unknown":1}', selected: false},
        {name: 'code', title: 'Code', description: '', values: '{"minwords":0}', selected: true}]})}</form>`);
    (await load('presets')).init();
    $('[data-preset="seminar"]').click();
    assert.equal($('#id_minwords').value, '100');
    assert.equal($('[name="preset"]').value, 'seminar');
    assert.equal($('[data-preset="code"]').getAttribute('aria-pressed'), 'false');
});

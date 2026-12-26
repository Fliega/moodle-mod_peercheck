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
 * Timers of the current state. All stop when the state changes.
 *
 * @module     mod_peercheck/clock
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {number[]} */
const timers = [];

/**
 * Calls a function again and again until the state changes.
 *
 * @param {Function} action
 * @param {number} milliseconds
 */
export const every = (action, milliseconds) => {
    timers.push(window.setInterval(action, milliseconds));
};

/**
 * Stops all timers.
 */
export const stopAll = () => {
    timers.splice(0).forEach((timer) => window.clearInterval(timer));
};

/**
 * Counts down by the clock, so that a sleeping tab does not stop the time.
 *
 * @param {number} seconds
 * @param {Function} tick Gets the seconds left
 */
export const countdown = (seconds, tick) => {
    const end = Date.now() + seconds * 1000;
    let done = false;
    const update = () => {
        if (done) {
            return;
        }
        const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        done = left === 0;
        tick(left);
    };
    update();
    every(update, 500);
};

/**
 * Writes seconds as minutes and seconds.
 *
 * @param {number} seconds
 * @returns {string}
 */
export const format = (seconds) => `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;

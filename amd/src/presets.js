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
 * Fills in the settings form when a preset card is chosen.
 *
 * @module     mod_peercheck/presets
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Sets one field of the form and tells the form about it.
 *
 * @param {HTMLFormElement} form
 * @param {string} name
 * @param {string|number} value
 */
const setField = (form, name, value) => {
    const field = form.querySelector(`#id_${name}`);
    if (!field) {
        return;
    }
    field.value = value;
    field.dispatchEvent(new Event('change', {bubbles: true}));
};

/**
 * Starts the cards.
 */
export const init = () => {
    const region = document.querySelector('[data-region="mpc-presets"]');
    const form = region?.closest('form');
    if (!form) {
        return;
    }
    region.addEventListener('click', (e) => {
        const card = e.target.closest('[data-preset]');
        if (!card) {
            return;
        }
        const values = JSON.parse(card.dataset.values);
        Object.keys(values).forEach((name) => setField(form, name, values[name]));
        form.querySelector('input[name="preset"]').value = card.dataset.preset;
        region.querySelectorAll('[data-preset]').forEach((other) => {
            other.setAttribute('aria-pressed', other === card ? 'true' : 'false');
        });
    });
};

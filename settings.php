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
 * Site settings of PeerCheck.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtext(
        'mod_peercheck/mindwell',
        new lang_string('mindwell', 'mod_peercheck'),
        new lang_string('mindwell_desc', 'mod_peercheck'),
        15,
        '/^([0-9]|[1-9][0-9]|[1-2][0-9][0-9]|300)$/'
    ));
    $settings->add(new admin_setting_configtext(
        'mod_peercheck/maxsimilarity',
        new lang_string('maxsimilarity', 'mod_peercheck'),
        new lang_string('maxsimilarity_desc', 'mod_peercheck'),
        80,
        '/^([5-9][0-9]|100)$/'
    ));
    $settings->add(new admin_setting_configtextarea(
        'mod_peercheck/blockedwords',
        new lang_string('blockedwords', 'mod_peercheck'),
        new lang_string('blockedwords_desc', 'mod_peercheck'),
        'arsehole, asshole, bastard, bitch, cunt, fuck, fucker, fucking, motherfucker, shit, slut, twat, wanker, whore',
        PARAM_TEXT
    ));
}

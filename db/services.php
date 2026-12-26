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
 * Web services of PeerCheck.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_peercheck_add_message' => [
        'classname' => 'mod_peercheck\external\add_message',
        'description' => 'Adds a question to the author of a response, or the reply of the author.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
    'mod_peercheck_delete_message' => [
        'classname' => 'mod_peercheck\external\delete_message',
        'description' => 'Deletes a question or a reply.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:moderate',
    ],
    'mod_peercheck_flag_response' => [
        'classname' => 'mod_peercheck\external\flag_response',
        'description' => 'Reports a response to the teacher.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
    'mod_peercheck_moderate_response' => [
        'classname' => 'mod_peercheck\external\moderate_response',
        'description' => 'Picks, hides or shows a response, or closes its reports.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:moderate',
    ],
    'mod_peercheck_recalculate' => [
        'classname' => 'mod_peercheck\external\recalculate',
        'description' => 'Calculates ratings and grades now.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:moderate',
    ],
    'mod_peercheck_save_draft' => [
        'classname' => 'mod_peercheck\external\save_draft',
        'description' => 'Saves a draft.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
    'mod_peercheck_save_revision' => [
        'classname' => 'mod_peercheck\external\save_revision',
        'description' => 'Stores the revision of the own response.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
    'mod_peercheck_start_response' => [
        'classname' => 'mod_peercheck\external\start_response',
        'description' => 'Starts a response and its time limit.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
    'mod_peercheck_start_revision' => [
        'classname' => 'mod_peercheck\external\start_revision',
        'description' => 'Starts the time for the revision.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
    'mod_peercheck_submit_comparison' => [
        'classname' => 'mod_peercheck\external\submit_comparison',
        'description' => 'Stores the vote on a pair.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
    'mod_peercheck_submit_response' => [
        'classname' => 'mod_peercheck\external\submit_response',
        'description' => 'Hands in a response.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
    'mod_peercheck_toggle_upvote' => [
        'classname' => 'mod_peercheck\external\toggle_upvote',
        'description' => 'Gives an upvote or takes it back.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/peercheck:submit',
    ],
];

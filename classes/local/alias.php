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

namespace mod_peercheck\local;

/**
 * Pseudonyms such as "Stoic Kepler".
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class alias {
    /** @var string[] Names of people of science */
    private const NAMES = [
        'Ampere', 'Archimedes', 'Aristotle', 'Avicenna', 'Bohr', 'Boyle', 'Carson', 'Copernicus', 'Curie', 'Dalton', 'Darwin',
        'Einstein', 'Euclid', 'Euler', 'Faraday', 'Fermi', 'Franklin', 'Galileo', 'Gauss', 'Goodall', 'Heisenberg', 'Herschel',
        'Hopper', 'Hubble', 'Hypatia', 'Johnson', 'Kepler', 'Khwarizmi', 'Kovalevskaya', 'Lamarr', 'Leavitt', 'Lovelace',
        'Maxwell', 'Meitner', 'Mendel', 'Mirzakhani', 'Newton', 'Noether', 'Pascal', 'Pasteur', 'Planck', 'Ptolemy', 'Raman',
        'Ramanujan', 'Sagan', 'Somerville', 'Tesla', 'Turing', 'Volta', 'Wu',
    ];

    /**
     * A pseudonym nobody has in this activity.
     *
     * @param int $peercheckid
     * @return string
     */
    public static function create(int $peercheckid): string {
        global $DB;
        $adjectives = array_map('trim', explode(',', get_string('aliasadjectives', 'mod_peercheck')));
        for ($try = 0; $try < 50; $try++) {
            $parts = (object) [
                'adjective' => $adjectives[random_int(0, count($adjectives) - 1)],
                'name' => self::NAMES[random_int(0, count(self::NAMES) - 1)],
            ];
            $alias = get_string('alias', 'mod_peercheck', $parts);
            if ($try >= 5) {
                // Large cohorts run out of plain names.
                $alias .= ' ' . random_int(2, 9999);
            }
            if (!$DB->record_exists('peercheck_submissions', ['peercheckid' => $peercheckid, 'aliasname' => $alias])) {
                return $alias;
            }
        }
        throw new \moodle_exception('error_busy', 'mod_peercheck');
    }
}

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
     * A pseudonym nobody has in this activity. It is in the language of the site, because the one of the author could
     * give the author away.
     *
     * @param int $peercheckid
     * @return string
     */
    public static function create(int $peercheckid): string {
        global $CFG, $DB;
        $strings = get_string_manager();
        $list = $strings->get_string('aliasadjectives', 'mod_peercheck', null, $CFG->lang);
        $adjectives = array_map('trim', explode(',', $list));
        for ($try = 0; $try < 50; $try++) {
            $parts = (object) [
                'adjective' => $adjectives[random_int(0, count($adjectives) - 1)],
                'name' => self::NAMES[random_int(0, count(self::NAMES) - 1)],
            ];
            $alias = $strings->get_string('alias', 'mod_peercheck', $parts, $CFG->lang);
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

    /**
     * A random number that stands for a response in the browser. Ids would show the order in which people started.
     *
     * @param int $peercheckid
     * @return int
     */
    public static function token(int $peercheckid): int {
        global $DB;
        do {
            $token = random_int(1, 2147483647);
        } while ($DB->record_exists('peercheck_submissions', ['peercheckid' => $peercheckid, 'token' => $token]));
        return $token;
    }

    /**
     * Id of the response behind a number from the browser.
     *
     * @param int $peercheckid
     * @param int $token
     * @return int
     */
    public static function resolve(int $peercheckid, int $token): int {
        global $DB;
        $id = $DB->get_field('peercheck_submissions', 'id', ['peercheckid' => $peercheckid, 'token' => $token]);
        return $id ? (int) $id : throw new \moodle_exception('error_notfound', 'mod_peercheck');
    }
}

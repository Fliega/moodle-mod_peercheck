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
 * Ready-made settings a teacher chooses with one click.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class presets {
    /** @var string Universities */
    public const HIGHERED = 'highered';

    /** @var string Schools */
    public const K12 = 'k12';

    /**
     * Values of the settings form for each preset.
     *
     * @return array[] Keyed by the name of the preset
     */
    public static function all(): array {
        $weights = ['weightsub' => 40, 'weightrev' => 40, 'weightqual' => 20];
        return [
            'exitticket' => [
                'classmode' => self::K12,
                'requiredpairs' => 3,
                'minwords' => 10,
                'maxwords' => 120,
                'timelimit' => 600,
                'revisiontime' => 180,
                'compareprompt' => '',
            ] + $weights,
            'seminar' => [
                'classmode' => self::HIGHERED,
                'requiredpairs' => 3,
                'minwords' => 100,
                'maxwords' => 400,
                'timelimit' => 0,
                'revisiontime' => 180,
                'compareprompt' => '',
            ] + $weights,
            'code' => [
                'classmode' => self::HIGHERED,
                'requiredpairs' => 3,
                'minwords' => 0,
                'maxwords' => 800,
                'timelimit' => 0,
                'revisiontime' => 180,
                'compareprompt' => get_string('compareprompt_code', 'mod_peercheck'),
            ] + $weights,
        ];
    }

    /**
     * Data for the cards at the top of the settings form.
     *
     * @param string $current Preset chosen last
     * @return array
     */
    public static function export(string $current): array {
        $cards = [];
        foreach (self::all() as $name => $values) {
            $cards[] = [
                'name' => $name,
                'title' => get_string('preset_' . $name, 'mod_peercheck'),
                'description' => get_string('preset_' . $name . '_desc', 'mod_peercheck'),
                'values' => json_encode($values),
                'selected' => $name === $current,
            ];
        }
        return ['presets' => $cards];
    }
}

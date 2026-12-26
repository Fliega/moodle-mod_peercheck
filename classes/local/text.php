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
 * Rules for texts of learners, and how they are shown.
 *
 * Responses are Markdown without HTML. Formulas between \( \), \[ \] or $$ $$ reach the filters of the site unchanged.
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text {
    /** @var int Longest response in characters */
    public const MAX_CONTENT = 20000;

    /** @var int Longest key takeaway in characters */
    public const MAX_HEADLINE = 140;

    /** @var int Longest reason, question or reply in characters */
    public const MAX_NOTE = 1000;

    /** @var int Quotes and lists inside each other */
    private const MAX_LEVELS = 5;

    /** @var string Stands for "<" while Markdown is converted */
    private const LESS = "\u{E000}";

    /** @var string Surrounds the number of a formula while Markdown is converted */
    private const MATH = "\u{E001}";

    /**
     * Repairs the encoding and the line ends, and removes spaces at both ends.
     *
     * @param string $text
     * @return string
     */
    public static function normalise(string $text): string {
        $text = str_replace(["\r\n", "\r"], "\n", (string) fix_utf8($text));
        return trim(str_replace([self::LESS, self::MATH], '', $text));
    }

    /**
     * Repairs a text and refuses one that is too long.
     *
     * @param string $text
     * @param int $max Characters
     * @return string
     */
    public static function limited(string $text, int $max): string {
        $text = self::normalise($text);
        if (\core_text::strlen($text) > $max) {
            throw new \moodle_exception('error_toolong', 'mod_peercheck', '', $max);
        }
        return $text;
    }

    /**
     * Repairs a text of one line.
     *
     * @param string $text
     * @param int $max Characters
     * @return string
     */
    public static function line(string $text, int $max): string {
        return self::limited((string) preg_replace('/\s+/u', ' ', self::normalise($text)), $max);
    }

    /**
     * Number of words. The browser counts in the same way, see drafting.js.
     *
     * @param string $text
     * @return int
     */
    public static function words(string $text): int {
        $pattern = "/[\\p{Han}\\p{Hiragana}\\p{Katakana}]|[\\p{L}\\p{N}][\\p{L}\\p{M}\\p{N}'\u{2019}_-]*/u";
        return (int) preg_match_all($pattern, $text);
    }

    /**
     * How much two reasons are alike.
     *
     * @param string $one
     * @param string $two
     * @return float Percent
     */
    public static function similarity(string $one, string $two): float {
        $clean = fn(string $text): string => \core_text::substr(
            trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', \core_text::strtolower($text))),
            0,
            500
        );
        similar_text($clean($one), $clean($two), $percent);
        return $percent;
    }

    /**
     * Refuses texts with a blocked word. Used in the mode for schools.
     *
     * @param string ...$texts
     */
    public static function check_words(string ...$texts): void {
        $words = preg_split('/[,\n]+/', (string) get_config('mod_peercheck', 'blockedwords'));
        $words = array_filter(array_map('trim', $words), fn(string $word): bool => $word !== '');
        if (!$words) {
            return;
        }
        $pattern = implode('|', array_map(fn(string $word): string => preg_quote($word, '/'), $words));
        foreach ($texts as $text) {
            if (preg_match('/(?<![\p{L}\p{N}])(' . $pattern . ')(?![\p{L}\p{N}])/iu', $text)) {
                throw new \moodle_exception('error_blockedword', 'mod_peercheck');
            }
        }
    }

    /**
     * Turns a response into HTML.
     *
     * @param string $text
     * @param \core\context $context
     * @return string Clean HTML
     */
    public static function render(string $text, \core\context $context): string {
        global $CFG, $PAGE;
        require_once($CFG->libdir . '/weblib.php');
        require_once($CFG->libdir . '/filterlib.php');
        $text = self::flatten(self::normalise($text));
        $formulas = [];
        // Code comes first in the pattern, so that formulas in code stay code.
        $code = '^\x60{3}.*?^\x60{3}|\x60[^\x60\n]+\x60';
        $pattern = '/' . $code . '|\\\\\(.{1,2000}?\\\\\)|\\\\\[.{1,2000}?\\\\\]|\$\$.{1,2000}?\$\$/msu';
        $marked = preg_replace_callback($pattern, function (array $match) use (&$formulas): string {
            if ($match[0][0] === "\x60") {
                return $match[0];
            }
            $formulas[] = $match[0];
            return self::MATH . (count($formulas) - 1) . self::MATH;
        }, $text) ?? $text;

        $html = markdown_to_html(str_replace('<', self::LESS, $marked));
        $html = str_replace(self::LESS, '&lt;', $html);
        $restore = fn(array $match): string => s($formulas[(int) $match[1]] ?? '');
        $html = (string) preg_replace_callback('/' . self::MATH . '(\d+)' . self::MATH . '/u', $restore, $html);
        // Pictures from other servers would tell those servers who reads the response.
        $html = (string) preg_replace('/<img\b[^>]*>/i', '', $html);
        $html = format_text($html, FORMAT_HTML, ['context' => $context, 'filter' => false]);
        // Players load their files at once, so those filters are left out for the same reason. Formulas need the others.
        $filters = \filter_manager::instance();
        $filters->setup_page_for_filters($PAGE, $context);
        return $filters->filter_text($html, $context, [], ['mediaplugin', 'displayh5p', 'activitynames']);
    }

    /**
     * Limits quotes and lists inside each other. Hundreds of levels would use up the memory of the server.
     *
     * @param string $text
     * @return string
     */
    private static function flatten(string $text): string {
        // A line such as "- - -" is a ruler and no list.
        $text = preg_replace('/^ {0,3}([-*])(?:[ \t]++\1){2,}+[ \t]*$/mu', '***', $text) ?? '';
        $mark = '[ \t]*(?:>|(?:[-+*]|\d+\.)(?=[ \t]))';
        $pattern = '/^((?:' . $mark . '){' . self::MAX_LEVELS . '}[ \t]*+\d*+)(?=>|[-+*.][ \t])/mu';
        return preg_replace($pattern, '$1\\\\', $text) ?? '';
    }

    /**
     * Beginning of a response as plain text, for a card.
     *
     * @param string $text
     * @return string Plain text, not escaped
     */
    public static function preview(string $text): string {
        $text = (string) preg_replace('/(?<![\w*])\*{1,3}(?=[^\s*])([^*\n]*[^\s*])\*{1,3}(?![\w*])/u', '$1', $text);
        $marks = ['/^\x60\x60\x60.*$/mu', '/^\s*(#{1,6}|>|[-*+]|\d+\.)\s+/mu', '/\x60+/u', '/\s+/u'];
        $text = (string) preg_replace($marks, ['', '', '', ' '], $text);
        $text = trim($text);
        return \core_text::strlen($text) > 280 ? rtrim(\core_text::substr($text, 0, 280)) . '...' : $text;
    }
}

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

namespace mod_peercheck;

use mod_peercheck\local\text;

/**
 * Tests for the texts of learners.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_peercheck\local\text
 */
final class text_test extends \advanced_testcase {
    /**
     * Signs, code and formulas survive, HTML and pictures do not.
     */
    public function test_render(): void {
        $this->resetAfterTest();
        $context = \core\context\system::instance();
        $html = text::render('It holds for n<30 and p<0.05, if a<b and c>d.', $context);
        $this->assertStringContainsString('n&lt;30 and p&lt;0.05, if a&lt;b and c&gt;d.', $html);

        $fence = str_repeat(chr(96), 3);
        $html = text::render("**Bold**\n\n$fence\nif (a<b) { return \"x\"; }\n$fence", $context);
        $this->assertStringContainsString('<strong>Bold</strong>', $html);
        $this->assertStringContainsString('if (a&lt;b) { return ', $html);
        $this->assertStringContainsString('<code', $html);

        $html = text::render('Then \(a_1 * b_2 * c<d\) and $$x_1 _y_ z$$.', $context);
        $this->assertStringContainsString('\(a_1 * b_2 * c&lt;d\)', $html);
        $this->assertStringContainsString('$$x_1 _y_ z$$', $html);

        $hostile = '<script>alert(1)</script><b onclick="x()">Ann</b> [x](javascript:alert(1)) ![p](https://example.com/p.png)';
        $html = text::render($hostile, $context);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<b', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    /**
     * Long texts with many openers of formulas do not take long and lose nothing.
     */
    public function test_render_hostile(): void {
        $this->resetAfterTest();
        $start = hrtime(true);
        $html = text::render(str_repeat('\( ', 6000) . 'end', \core\context\system::instance());
        $this->assertLessThan(5, (hrtime(true) - $start) / 1e9);
        $this->assertStringContainsString('end', $html);
    }

    /**
     * Words of different languages are counted.
     */
    public function test_words(): void {
        $this->assertSame(0, text::words(" \n - * "));
        $this->assertSame(5, text::words("It doesn\u{2019}t matter, n<30 !"));
        $this->assertSame(4, text::words("\u{6211}\u{559C}\u{6B22}\u{8336}"));
        $this->assertSame(2, text::words("\u{00DC}bergro\u{00DF}e S\u{00E4}tze"));
    }

    /**
     * Copies with small changes are recognised.
     */
    public function test_similarity(): void {
        $one = 'The first answer names three sources and explains the method.';
        $this->assertGreaterThan(90, text::similarity($one, 'the first answer names three sources, and explains the method!!'));
        $this->assertLessThan(60, text::similarity($one, 'Better structure, and the graph supports its claim about sleep.'));
    }

    /**
     * Blocked words count as whole words in any case.
     */
    public function test_check_words(): void {
        $this->resetAfterTest();
        set_config('blockedwords', "darn, \u{00FC}bel\nheck", 'mod_peercheck');
        text::check_words('Darning a sock', 'Checkmate');
        foreach (['Oh DARN!', "Das ist \u{00DC}BEL", 'What the heck'] as $text) {
            try {
                text::check_words('Fine', $text);
                $this->fail($text);
            } catch (\moodle_exception $e) {
                $this->assertSame('error_blockedword', $e->errorcode);
            }
        }
        set_config('blockedwords', '', 'mod_peercheck');
        text::check_words('darn');
    }

    /**
     * Limits count characters, and lines are joined.
     */
    public function test_limits(): void {
        $this->assertSame('a b', text::line(" a\r\n\tb ", 3));
        $this->assertSame(str_repeat("\u{00FC}", 5), text::limited(str_repeat("\u{00FC}", 5), 5));
        $this->expectException(\moodle_exception::class);
        text::limited('abcdef', 5);
    }

    /**
     * A card shows plain text.
     */
    public function test_preview(): void {
        $text = "# Title\n\n- First point\n- **Second** " . chr(96) . 'n<30' . chr(96);
        $this->assertSame('Title First point Second n<30', text::preview($text));
        $this->assertLessThanOrEqual(283, \core_text::strlen(text::preview(str_repeat('word ', 200))));
    }
}

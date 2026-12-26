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

use mod_peercheck\local\rating;

/**
 * Tests for the arithmetic of the ratings.
 *
 * @package    mod_peercheck
 * @category   test
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_peercheck\local\rating
 */
final class rating_test extends \basic_testcase {
    /**
     * Votes in short form.
     *
     * @param array[] $votes Winner, loser and reviewer
     * @return array[]
     */
    private static function votes(array $votes): array {
        $name = fn(array $vote): array => ['winner' => $vote[0], 'loser' => $vote[1], 'reviewer' => $vote[2] ?? 1];
        return array_map($name, $votes);
    }

    /**
     * An expected result moves the ratings less than a surprise.
     */
    public function test_elo_gain(): void {
        $this->assertEqualsWithDelta(16, rating::elo_gain(1500, 1500), 0.001);
        $this->assertEqualsWithDelta(2.909, rating::elo_gain(1900, 1500), 0.001);
        $this->assertEqualsWithDelta(29.091, rating::elo_gain(1500, 1900), 0.001);
        $this->assertEqualsWithDelta(8, rating::elo_gain(1500, 1500, 0.5), 0.001);
    }

    /**
     * Strengths follow the votes, are finite, and do not depend on the order of the votes.
     */
    public function test_strengths(): void {
        $votes = self::votes([[1, 2], [2, 3], [1, 3], [1, 2]]);
        $strength = rating::strengths($votes);
        $this->assertGreaterThan($strength[2], $strength[1]);
        $this->assertGreaterThan($strength[3], $strength[2]);
        $this->assertTrue(is_finite($strength[1]) && $strength[3] > 0);
        $reversed = rating::strengths(array_reverse($votes));
        foreach ($strength as $id => $value) {
            $this->assertEqualsWithDelta($value, $reversed[$id], 0.000001);
        }
        $this->assertSame([], rating::strengths([]));
        $this->assertSame(1500.0, rating::to_rating(1.0));
        $this->assertSame(1900.0, rating::to_rating(10.0));
    }

    /**
     * Votes with little weight count less.
     */
    public function test_strengths_with_weights(): void {
        $votes = self::votes([[1, 2, 10], [2, 1, 20]]);
        $equal = rating::strengths($votes);
        $this->assertEqualsWithDelta($equal[1], $equal[2], 0.000001);
        $weighted = rating::strengths($votes, [20 => 0.1]);
        $this->assertGreaterThan($weighted[2], $weighted[1]);
    }

    /**
     * A person who always contradicts the others loses influence, the others keep it.
     */
    public function test_agreement_and_weight(): void {
        $votes = [];
        for ($reviewer = 1; $reviewer <= 6; $reviewer++) {
            $votes = array_merge($votes, [[1, 2, $reviewer], [2, 3, $reviewer], [1, 3, $reviewer]]);
        }
        $votes = array_merge($votes, [[2, 1, 7], [3, 2, 7], [3, 1, 7], [1, 2, 8]]);
        $agreement = rating::agreement(self::votes($votes));
        $this->assertEqualsWithDelta(1.0, $agreement[1], 0.001);
        $this->assertEqualsWithDelta(0.0, $agreement[7], 0.001);
        $this->assertArrayNotHasKey(8, $agreement, 'One vote is not enough');
        $this->assertSame(1.0, rating::weight($agreement[1]));
        $this->assertSame(rating::MIN_WEIGHT, rating::weight($agreement[7]));
        $this->assertSame(1.0, rating::weight(0.5));
        $this->assertSame(rating::MIN_WEIGHT, rating::weight(0.14));
        $this->assertEqualsWithDelta(0.55, rating::weight(0.325), 0.001);
    }

    /**
     * The best gets 100, the last 0, and equal ratings share a position.
     */
    public function test_percentiles(): void {
        $this->assertEquals([1 => 100, 2 => 50, 3 => 0], rating::percentiles([1 => 1600.0, 2 => 1500.0, 3 => 1400.0]));
        $this->assertEquals([1 => 100, 2 => 25, 3 => 25], rating::percentiles([1 => 1600.0, 2 => 1500.0, 3 => 1500.0]));
        $this->assertEquals([1 => 50, 2 => 50], rating::percentiles([1 => 1500.0, 2 => 1500.0]));
        $this->assertSame([], rating::percentiles([1 => 1500.0]));
    }

    /**
     * Many votes in the same direction are reliable, contradictions are not.
     */
    public function test_reliability(): void {
        $clear = $mixed = [];
        for ($round = 0; $round < 10; $round++) {
            for ($one = 1; $one <= 6; $one++) {
                for ($two = $one + 1; $two <= 6; $two++) {
                    $clear[] = [$one, $two];
                    $mixed[] = ($round + $one + $two) % 2 ? [$one, $two] : [$two, $one];
                }
            }
        }
        $this->assertGreaterThan(0.7, rating::reliability(self::votes($clear)));
        $this->assertLessThan(0.3, rating::reliability(self::votes($mixed)));
        $this->assertNull(rating::reliability(self::votes([[1, 2], [3, 4]])));
    }

    /**
     * A thousand responses are calculated within seconds.
     */
    public function test_large_cohort(): void {
        $votes = [];
        for ($i = 0; $i < 3000; $i++) {
            $votes[] = [$i % 1000, ($i * 7 + 13) % 1000 === $i % 1000 ? 1 : ($i * 7 + 13) % 1000, intdiv($i, 3)];
        }
        $start = hrtime(true);
        rating::agreement(self::votes($votes));
        $this->assertLessThan(10, (hrtime(true) - $start) / 1e9);
    }
}

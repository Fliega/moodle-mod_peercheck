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
 * Turns votes on pairs into ratings. Only arithmetic, no database.
 *
 * A vote is an array with the keys "winner", "loser" (ids of responses) and "reviewer" (id of a person).
 *
 * @package    mod_peercheck
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rating {
    /** @var float Rating of a response nobody has compared */
    public const START = 1500.0;

    /** @var int How far one vote moves a rating */
    public const VOLATILITY = 32;

    /** @var int Rounds of the estimation */
    public const ITERATIONS = 15;

    /** @var float Smallest influence of a person */
    public const MIN_WEIGHT = 0.1;

    /** @var int Votes a person needs before the influence changes */
    public const MIN_VOTES = 3;

    /** @var float Half a win and half a defeat against an average response keep all ratings finite */
    private const PRIOR = 0.5;

    /**
     * Points that move from the loser to the winner of one vote (Elo).
     *
     * @param float $winner Rating of the winner
     * @param float $loser Rating of the loser
     * @param float $weight Influence of the person, 0 to 1
     * @return float
     */
    public static function elo_gain(float $winner, float $loser, float $weight = 1.0): float {
        $expected = 1 / (1 + 10 ** (($loser - $winner) / 400));
        return self::VOLATILITY * $weight * (1 - $expected);
    }

    /**
     * Strength of each response from all votes together (Bradley-Terry model). The order of the votes does not matter.
     *
     * @param array[] $votes
     * @param float[] $weights Influence by person, 1 where missing
     * @return float[] Strength by response, 1 is average
     */
    public static function strengths(array $votes, array $weights = []): array {
        $wins = $strength = $pairs = [];
        foreach ($votes as $vote) {
            [$winner, $loser] = [$vote['winner'], $vote['loser']];
            $weight = $weights[$vote['reviewer']] ?? 1.0;
            $wins[$winner] = ($wins[$winner] ?? self::PRIOR) + $weight;
            $wins[$loser] ??= self::PRIOR;
            $pairs[$winner][$loser] = ($pairs[$winner][$loser] ?? 0) + $weight;
            $pairs[$loser][$winner] = ($pairs[$loser][$winner] ?? 0) + $weight;
            $strength[$winner] = $strength[$loser] = 1.0;
        }
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $next = [];
            foreach ($strength as $id => $own) {
                $sum = 2 * self::PRIOR / ($own + 1);
                foreach ($pairs[$id] as $other => $count) {
                    $sum += $count / ($own + $strength[$other]);
                }
                $next[$id] = $wins[$id] / $sum;
            }
            $strength = $next;
        }
        return $strength;
    }

    /**
     * Converts a strength to the scale of the ratings.
     *
     * @param float $strength
     * @return float
     */
    public static function to_rating(float $strength): float {
        return round(self::START + 400 * log10($strength), 2);
    }

    /**
     * How often each person agrees with the others. The own vote is taken out before it is compared.
     *
     * @param array[] $votes
     * @return float[] Share from 0 to 1 by person, only for people with enough votes
     */
    public static function agreement(array $votes): array {
        $strength = self::strengths($votes);
        $wins = $sums = [];
        foreach ($strength as $id => $value) {
            $wins[$id] = self::PRIOR;
            $sums[$id] = 2 * self::PRIOR / ($value + 1);
        }
        foreach ($votes as $vote) {
            $share = 1 / ($strength[$vote['winner']] + $strength[$vote['loser']]);
            $wins[$vote['winner']]++;
            $sums[$vote['winner']] += $share;
            $sums[$vote['loser']] += $share;
        }
        $agreed = $count = [];
        foreach ($votes as $vote) {
            ['winner' => $winner, 'loser' => $loser, 'reviewer' => $reviewer] = $vote;
            $share = 1 / ($strength[$winner] + $strength[$loser]);
            $winnerwithout = ($wins[$winner] - 1) / ($sums[$winner] - $share);
            $loserwithout = $wins[$loser] / ($sums[$loser] - $share);
            $count[$reviewer] = ($count[$reviewer] ?? 0) + 1;
            $agreed[$reviewer] = ($agreed[$reviewer] ?? 0) + (1 + ($winnerwithout <=> $loserwithout)) / 2;
        }
        $result = [];
        foreach ($count as $reviewer => $number) {
            if ($number >= self::MIN_VOTES) {
                $result[$reviewer] = $agreed[$reviewer] / $number;
            }
        }
        return $result;
    }

    /**
     * Influence of a person. Full from half agreement on, the minimum below 15 percent.
     *
     * @param float $agreement 0 to 1
     * @return float
     */
    public static function weight(float $agreement): float {
        $share = ($agreement - 0.15) / (0.5 - 0.15);
        return round(self::MIN_WEIGHT + (1 - self::MIN_WEIGHT) * max(0.0, min(1.0, $share)), 3);
    }

    /**
     * Position of each response, 100 for the best and 0 for the last. Equal ratings share the middle position.
     *
     * @param float[] $ratings By response
     * @return float[] Percent by response, empty for fewer than two
     */
    public static function percentiles(array $ratings): array {
        $total = count($ratings);
        if ($total < 2) {
            return [];
        }
        asort($ratings);
        $groups = $result = [];
        foreach ($ratings as $id => $rating) {
            $groups[sprintf('%.2f', $rating)][] = $id;
        }
        $below = 0;
        foreach ($groups as $ids) {
            foreach ($ids as $id) {
                $result[$id] = round(100 * ($below + (count($ids) - 1) / 2) / ($total - 1), 2);
            }
            $below += count($ids);
        }
        return $result;
    }

    /**
     * Reliability of the ranking (scale separation reliability): the share of the differences that is not chance.
     *
     * @param array[] $votes
     * @param float[] $weights Influence by person
     * @return float|null 0 to 1, null for fewer than five responses
     */
    public static function reliability(array $votes, array $weights = []): ?float {
        $strength = self::strengths($votes, $weights);
        $total = count($strength);
        if ($total < 5) {
            return null;
        }
        $information = array_map(fn(float $value): float => $value / ($value + 1) ** 2, $strength);
        foreach ($votes as $vote) {
            [$one, $two] = [$strength[$vote['winner']], $strength[$vote['loser']]];
            $share = ($weights[$vote['reviewer']] ?? 1.0) * $one * $two / ($one + $two) ** 2;
            $information[$vote['winner']] += $share;
            $information[$vote['loser']] += $share;
        }
        $logs = array_map('log', $strength);
        $mean = array_sum($logs) / $total;
        $variance = array_sum(array_map(fn(float $value): float => ($value - $mean) ** 2, $logs)) / ($total - 1);
        $error = array_sum(array_map(fn(float $value): float => 1 / $value, $information)) / $total;
        return $variance > 0 ? round(max(0.0, ($variance - $error) / $variance), 2) : 0.0;
    }
}

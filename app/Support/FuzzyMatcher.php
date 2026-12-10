<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Нечёткое сравнение строк (подстрока + триграммное сходство Жаккара).
 */
class FuzzyMatcher
{
    public static function matches(string $haystack, string $needle, float $threshold = 0.3): bool
    {
        $h = mb_strtolower(trim($haystack), 'UTF-8');
        $n = mb_strtolower(trim($needle), 'UTF-8');

        if ($h === '' || $n === '') {
            return false;
        }

        if (str_contains($h, $n) || str_contains($n, $h)) {
            return true;
        }

        return self::trigramSimilarity($h, $n) > $threshold;
    }

    public static function trigramSimilarity(string $a, string $b): float
    {
        $trigramsA = self::extractTrigrams($a);
        $trigramsB = self::extractTrigrams($b);

        if ($trigramsA === [] || $trigramsB === []) {
            return 0.0;
        }

        $intersection = count(array_intersect($trigramsA, $trigramsB));
        $union = count(array_unique(array_merge($trigramsA, $trigramsB)));

        return $union > 0 ? $intersection / $union : 0.0;
    }

    /**
     * @return list<string>
     */
    private static function extractTrigrams(string $text): array
    {
        $padded = '  ' . $text . ' ';
        $chars = mb_str_split($padded, 1, 'UTF-8');
        $count = count($chars);

        if ($count < 3) {
            return [];
        }

        $trigrams = [];
        for ($i = 0; $i <= $count - 3; $i++) {
            $trigrams[] = $chars[$i] . $chars[$i + 1] . $chars[$i + 2];
        }

        return array_values(array_unique($trigrams));
    }
}

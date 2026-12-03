<?php

namespace App\Support;

class Pluralizer
{
    /**
     * Склонение слова для русского языка:
     * 1 ответ, 3 ответа, 5 ответов, 21 ответ, 111 ответов.
     */
    public static function ru(int $count, string $one, string $few, string $many): string
    {
        $abs = abs($count) % 100;
        $last = $abs % 10;

        if ($abs >= 11 && $abs <= 19) {
            return $many;
        }

        if ($last === 1) {
            return $one;
        }

        if ($last >= 2 && $last <= 4) {
            return $few;
        }

        return $many;
    }

    public static function answers(int $count): string
    {
        return $count . ' ' . self::ru($count, 'ответ', 'ответа', 'ответов');
    }
}

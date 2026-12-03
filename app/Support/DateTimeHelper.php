<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class DateTimeHelper
{
    public static function timezone(): string
    {
        return (string) config('polls.timezone', 'Europe/Moscow');
    }

    public static function formatDisplay(?CarbonInterface $dt, string $format = 'd.m.Y H:i'): string
    {
        if ($dt === null) {
            return '—';
        }

        return $dt->copy()->setTimezone(self::timezone())->format($format);
    }

    public static function toInputValue(?CarbonInterface $dt): string
    {
        if ($dt === null) {
            return '';
        }

        return $dt->copy()->setTimezone(self::timezone())->format('Y-m-d\TH:i');
    }

    public static function parseInputToUtc(?string $value): ?CarbonImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return CarbonImmutable::parse($value, self::timezone())->setTimezone('UTC');
    }

    public static function dateStartToUtc(?string $date): ?CarbonImmutable
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        return CarbonImmutable::parse($date, self::timezone())->startOfDay()->setTimezone('UTC');
    }

    public static function dateEndToUtc(?string $date): ?CarbonImmutable
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        return CarbonImmutable::parse($date, self::timezone())->endOfDay()->setTimezone('UTC');
    }

    public static function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $minutes = intdiv($seconds, 60);
        $rem = $seconds % 60;

        return sprintf('%02d:%02d', $minutes, $rem);
    }
}

<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Format waktu WIB (design.md §3): `10.26 WIB`, `28 Okt 2026`.
 */
final class Wib
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public static function date(DateTimeInterface|string|null $value): string
    {
        $date = self::parse($value);
        if ($date === null) {
            return '-';
        }

        return $date->day.' '.self::MONTHS[$date->month - 1].' '.$date->year;
    }

    public static function time(DateTimeInterface|string|null $value): string
    {
        $date = self::parse($value);

        return $date === null ? '-' : $date->format('H.i').' WIB';
    }

    public static function dateTime(DateTimeInterface|string|null $value): string
    {
        $date = self::parse($value);

        return $date === null ? '-' : self::date($date).', '.$date->format('H.i');
    }

    public static function dayName(DateTimeInterface|string|null $value): string
    {
        $date = self::parse($value);

        return $date === null ? '-' : self::DAYS[$date->dayOfWeek];
    }

    /**
     * Format ISO untuk CSV (PRD 7.3): `2026-10-23 14:05:00`.
     */
    public static function iso(DateTimeInterface|string|null $value): string
    {
        $date = self::parse($value);

        return $date === null ? '' : $date->format('Y-m-d H:i:s');
    }

    public static function parse(DateTimeInterface|string|null $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->setTimezone(config('app.timezone'));
    }
}

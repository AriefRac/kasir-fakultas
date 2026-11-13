<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * Pilihan periode ringkasan di dashboard (`?period=`).
 */
enum DashboardPeriod: string
{
    use EnumHelpers;

    case Today = 'today';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function label(): string
    {
        return match ($this) {
            self::Today => 'Hari ini',
            self::Week => '7 hari terakhir',
            self::Month => 'Bulan ini',
            self::Year => 'Tahun ini',
        };
    }

    /**
     * Rentang periode berjalan, dari awal hari pertama sampai akhir hari ini.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(?CarbonImmutable $today = null): array
    {
        $today = ($today ?? CarbonImmutable::today())->startOfDay();

        $start = match ($this) {
            self::Today => $today,
            self::Week => $today->subDays(6),
            self::Month => $today->startOfMonth(),
            self::Year => $today->startOfYear(),
        };

        return [$start, $today->endOfDay()];
    }

    /**
     * Rentang pembanding dengan jumlah hari yang sama, tepat sebelum periode berjalan.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function previousRange(?CarbonImmutable $today = null): array
    {
        [$start, $end] = $this->range($today);
        $days = (int) $start->diffInDays($end->startOfDay()) + 1;

        return [$start->subDays($days), $start->subSecond()];
    }
}

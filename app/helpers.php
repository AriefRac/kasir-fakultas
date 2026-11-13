<?php

use App\Support\Money;
use App\Support\Wib;

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $amount): string
    {
        return Money::format($amount);
    }
}

if (! function_exists('wib_date')) {
    function wib_date(DateTimeInterface|string|null $value): string
    {
        return Wib::date($value);
    }
}

if (! function_exists('wib_time')) {
    function wib_time(DateTimeInterface|string|null $value): string
    {
        return Wib::time($value);
    }
}

if (! function_exists('wib_datetime')) {
    function wib_datetime(DateTimeInterface|string|null $value): string
    {
        return Wib::dateTime($value);
    }
}

if (! function_exists('mask_account')) {
    /**
     * Samarkan nomor rekening/identitas di daftar: `BSI ····4821` (design.md §3, NFR-02).
     */
    function mask_account(?string $number, ?string $prefix = null): string
    {
        if ($number === null || $number === '') {
            return '-';
        }
        $tail = substr($number, -4);

        return trim(($prefix ? $prefix.' ' : '').'····'.$tail);
    }
}

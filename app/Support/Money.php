<?php

namespace App\Support;

/**
 * Format dan aritmetika rupiah. Semua nominal adalah bilangan bulat rupiah (PRD 2.3 no. 6).
 */
final class Money
{
    /**
     * `Rp16.600`: tanpa spasi, titik pemisah ribuan, tanpa desimal (design.md §3).
     */
    public static function format(int|float|null $amount): string
    {
        $amount = (int) ($amount ?? 0);
        $sign = $amount < 0 ? '−' : '';

        return $sign.'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Angka tanpa "Rp", tetap dengan pemisah ribuan (untuk kolom tabel yang sudah berjudul Rp).
     */
    public static function number(int|float|null $amount): string
    {
        return number_format((int) ($amount ?? 0), 0, ',', '.');
    }

    /**
     * Persentase dari basis poin, dibulatkan half-up ke Rp1 (PRD 5.2).
     */
    public static function percentOf(int $amount, int $basisPoints): int
    {
        return intdiv($amount * $basisPoints + 5000, 10000);
    }

    /**
     * Basis poin ke teks persen: 1500 → "15%", 1250 → "12,5%".
     */
    public static function bpToPercent(int $basisPoints): string
    {
        $value = $basisPoints / 100;

        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',').'%';
    }

    /**
     * Ubah input rupiah dari form ("16.600", "Rp16.600") menjadi int.
     */
    public static function parse(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value)) {
            return $value;
        }
        $digits = preg_replace('/[^0-9\-]/', '', (string) $value);

        return $digits === '' || $digits === '-' ? null : (int) $digits;
    }
}

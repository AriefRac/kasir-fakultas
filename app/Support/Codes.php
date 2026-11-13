<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Pembuat kode dokumen berurutan: SUP-001, TT-20261110-001, RFD-20261110-001.
 */
final class Codes
{
    public static function next(string $table, string $prefix, int $pad = 3, string $column = 'code'): string
    {
        $last = DB::table($table)
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc($column)
            ->value($column);

        $number = 1;
        if (is_string($last) && preg_match('/(\d+)$/', $last, $m) === 1) {
            $number = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $number, $pad, '0', STR_PAD_LEFT);
    }

    public static function daily(string $table, string $prefix, int $pad = 3): string
    {
        return self::next($table, $prefix.'-'.now()->format('Ymd').'-', $pad);
    }
}

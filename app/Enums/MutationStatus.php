<?php

namespace App\Enums;

enum MutationStatus: string
{
    use EnumHelpers;

    case Matched = 'matched';
    case Unidentified = 'unidentified';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Matched => 'Cocok',
            self::Unidentified => 'Mutasi tanpa transaksi',
            self::Returned => 'Dikembalikan',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Matched => 'success',
            self::Unidentified => 'danger',
            self::Returned => 'neutral',
        };
    }
}

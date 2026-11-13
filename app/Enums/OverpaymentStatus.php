<?php

namespace App\Enums;

enum OverpaymentStatus: string
{
    use EnumHelpers;

    case Open = 'open';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Belum dikembalikan',
            self::Returned => 'Sudah dikembalikan',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Returned => 'success',
        };
    }
}

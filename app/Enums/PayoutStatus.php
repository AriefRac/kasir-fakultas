<?php

namespace App\Enums;

enum PayoutStatus: string
{
    use EnumHelpers;

    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum dibayar',
            self::Paid => 'Dibayar',
            self::Failed => 'Gagal',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Unpaid => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
        };
    }
}

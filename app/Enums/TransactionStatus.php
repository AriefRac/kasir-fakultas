<?php

namespace App\Enums;

enum TransactionStatus: string
{
    use EnumHelpers;

    case Paid = 'paid';
    case Unfunded = 'unfunded';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Lunas',
            self::Unfunded => 'Tanpa dana',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::Unfunded => 'danger',
        };
    }
}

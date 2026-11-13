<?php

namespace App\Enums;

enum TransactionStatus: string
{
    use EnumHelpers;

    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Unfunded = 'unfunded';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Lunas',
            self::PartiallyRefunded => 'Direfund sebagian',
            self::Refunded => 'Direfund',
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
            self::PartiallyRefunded => 'warning',
            self::Refunded => 'neutral',
            self::Unfunded => 'danger',
        };
    }
}

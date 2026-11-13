<?php

namespace App\Enums;

enum CheckoutStatus: string
{
    use EnumHelpers;

    case Open = 'open';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Berjalan',
            self::Confirmed => 'Lunas',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::Confirmed => 'success',
            self::Cancelled => 'neutral',
        };
    }
}

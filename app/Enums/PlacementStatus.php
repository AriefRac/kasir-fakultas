<?php

namespace App\Enums;

enum PlacementStatus: string
{
    use EnumHelpers;

    case Active = 'active';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Dijual',
            self::Ended => 'Tidak dijual',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Ended => 'neutral',
        };
    }
}

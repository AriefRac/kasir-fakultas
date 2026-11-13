<?php

namespace App\Enums;

enum RecipientType: string
{
    use EnumHelpers;

    case Supplier = 'supplier';
    case Manager = 'manager';

    public function label(): string
    {
        return match ($this) {
            self::Supplier => 'Supplier',
            self::Manager => 'Pengelola',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Supplier => 'neutral',
            self::Manager => 'neutral',
        };
    }
}

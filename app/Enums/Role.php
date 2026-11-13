<?php

namespace App\Enums;

enum Role: string
{
    use EnumHelpers;

    case Admin = 'admin';
    case Dosen = 'dosen';
    case Kasir = 'kasir';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Dosen => 'Dosen Pengawas',
            self::Kasir => 'Kasir',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Admin => 'primary',
            self::Dosen => 'teal',
            self::Kasir => 'soft',
        };
    }
}

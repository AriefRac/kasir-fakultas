<?php

namespace App\Enums;

enum UserStatus: string
{
    use EnumHelpers;

    case PendingApproval = 'pending_approval';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Menunggu persetujuan Dosen',
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::PendingApproval => 'warning',
            self::Active => 'success',
            self::Inactive => 'neutral',
        };
    }
}

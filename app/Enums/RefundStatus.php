<?php

namespace App\Enums;

enum RefundStatus: string
{
    use EnumHelpers;

    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu persetujuan Dosen',
            self::Approved => 'Disetujui, belum ditransfer',
            self::Rejected => 'Ditolak',
            self::Paid => 'Selesai',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Requested => 'warning',
            self::Approved => 'warning',
            self::Rejected => 'danger',
            self::Paid => 'success',
        };
    }
}

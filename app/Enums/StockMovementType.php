<?php

namespace App\Enums;

enum StockMovementType: string
{
    use EnumHelpers;

    case In = 'in';
    case Sale = 'sale';
    case RefundRestock = 'refund_restock';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case ReturnToSupplier = 'return_to_supplier';
    case Damaged = 'damaged';
    case Expired = 'expired';
    case OpnameAdjust = 'opname_adjust';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Barang masuk',
            self::Sale => 'Terjual',
            self::RefundRestock => 'Kembali dari refund',
            self::TransferOut => 'Pindah keluar',
            self::TransferIn => 'Pindah masuk',
            self::ReturnToSupplier => 'Retur ke supplier',
            self::Damaged => 'Rusak',
            self::Expired => 'Kedaluwarsa',
            self::OpnameAdjust => 'Selisih opname',
        };
    }

    /**
     * Keluarga warna chip status (design.md §5 Pemetaan status).
     */
    public function tone(): string
    {
        return match ($this) {
            self::In => 'success',
            self::Sale => 'neutral',
            self::RefundRestock => 'neutral',
            self::TransferOut => 'neutral',
            self::TransferIn => 'neutral',
            self::ReturnToSupplier => 'neutral',
            self::Damaged => 'danger',
            self::Expired => 'danger',
            self::OpnameAdjust => 'warning',
        };
    }
}

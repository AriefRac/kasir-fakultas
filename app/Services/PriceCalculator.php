<?php

namespace App\Services;

use App\Models\Placement;
use App\Support\Money;

/**
 * Harga jual akhir = harga jual dasar supplier + biaya showcase. Komisi pengelola dipotong dari
 * harga jual dasar, dibulatkan half-up per unit (PRD v2.0 §5.2, design §7.6, TD-4).
 */
class PriceCalculator
{
    public function __construct(private Settings $settings) {}

    /**
     * @return array{base_selling_price:int, commission_bp:int, commission_unit:int, supplier_net_unit:int, cold_fee:int, final_selling_price:int}
     */
    public static function compute(int $baseSellingPrice, int $coldFee, int $commissionBp): array
    {
        $commissionUnit = Money::percentOf($baseSellingPrice, $commissionBp);

        return [
            'base_selling_price' => $baseSellingPrice,
            'commission_bp' => $commissionBp,
            'commission_unit' => $commissionUnit,
            'supplier_net_unit' => $baseSellingPrice - $commissionUnit,
            'cold_fee' => $coldFee,
            'final_selling_price' => $baseSellingPrice + $coldFee,
        ];
    }

    /**
     * @return array{base_selling_price:int, commission_bp:int, commission_unit:int, supplier_net_unit:int, cold_fee:int, final_selling_price:int}
     */
    public function forPlacement(Placement $placement, ?int $commissionBp = null): array
    {
        return self::compute(
            (int) $placement->product->base_selling_price,
            $placement->coldFee(),
            $commissionBp ?? $this->settings->commissionBp(),
        );
    }
}

<?php

namespace App\Services;

use App\Models\Placement;
use App\Support\Money;

/**
 * Harga jual = harga beli + markup (half-up ke Rp1) + biaya showcase (PRD 5.2).
 */
class PriceCalculator
{
    public function __construct(private Settings $settings) {}

    /**
     * @return array{purchase_price:int, markup_bp:int, markup_unit:int, cold_fee:int, selling_price:int}
     */
    public function compute(int $purchasePrice, int $markupBp, int $coldFee): array
    {
        $markupUnit = Money::percentOf($purchasePrice, $markupBp);

        return [
            'purchase_price' => $purchasePrice,
            'markup_bp' => $markupBp,
            'markup_unit' => $markupUnit,
            'cold_fee' => $coldFee,
            'selling_price' => $purchasePrice + $markupUnit + $coldFee,
        ];
    }

    /**
     * @return array{purchase_price:int, markup_bp:int, markup_unit:int, cold_fee:int, selling_price:int}
     */
    public function forPlacement(Placement $placement, ?int $markupBp = null): array
    {
        return $this->compute(
            (int) $placement->product->purchase_price,
            $markupBp ?? $this->settings->markupBp(),
            $placement->coldFee(),
        );
    }
}

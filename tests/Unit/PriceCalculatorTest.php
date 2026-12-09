<?php

use App\Models\Placement;
use App\Models\Showcase;
use App\Services\PriceCalculator;

/** PRD v2.0 §5.2, design §7.6, TD-4: harga jual dasar dari supplier, komisi dipotong dari hak supplier. */
it('adds only the cold fee on top of the base selling price', function () {
    $price = PriceCalculator::compute(7000, 500, 1500);

    expect($price)->toBe([
        'base_selling_price' => 7000,
        'commission_bp' => 1500,
        'commission_unit' => 1050,
        'supplier_net_unit' => 5950,
        'cold_fee' => 500,
        'final_selling_price' => 7500,
    ]);
});

it('rounds the commission half up per unit using integers', function (int $base, int $commission) {
    expect(PriceCalculator::compute($base, 0, 1500)['commission_unit'])->toBe($commission);
})->with([
    [7000, 1050],
    [3333, 500],
    [2500, 375],
    [4000, 600],
    [1, 0],
    [10, 2],
]);

it('keeps base = supplier net + commission for any price and rate', function () {
    mt_srand(20261210);
    for ($i = 0; $i < 200; $i++) {
        $base = mt_rand(1, 1_000_000);
        $bp = mt_rand(0, 10_000);
        $price = PriceCalculator::compute($base, 0, $bp);

        expect($price['supplier_net_unit'] + $price['commission_unit'])->toBe($base)
            ->and($price['supplier_net_unit'])->toBeGreaterThanOrEqual(0)
            ->and($price['final_selling_price'])->toBe($base);
    }
});

it('uses the showcase cold fee unless the placement overrides it', function () {
    $fridge = new Showcase(['cold_fee' => 500]);

    $inherit = (new Placement(['cold_fee_override' => null]))->setRelation('showcase', $fridge);
    $override = (new Placement(['cold_fee_override' => 300]))->setRelation('showcase', $fridge);

    expect($inherit->coldFee())->toBe(500)->and($override->coldFee())->toBe(300);
});

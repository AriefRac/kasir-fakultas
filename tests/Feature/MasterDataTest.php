<?php

use App\Enums\PlacementStatus;
use App\Models\AuditLog;
use App\Models\Placement;
use App\Models\Product;
use App\Models\Showcase;
use App\Models\Supplier;
use App\Services\PriceCalculator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;

it('computes selling prices as in PRD table 5.2', function (int $purchase, int $cold, int $expected) {
    expect(app(PriceCalculator::class)->compute($purchase, 1500, $cold)['selling_price'])->toBe($expected);
})->with([
    'Risoles · Rak Umum' => [5000, 0, 5750],
    'Donat · Rak Umum' => [2500, 0, 2875],
    'Es Teh · Rak Umum' => [4000, 0, 4600],
    'Es Teh · Kulkas' => [4000, 500, 5100],
    'half-up 2.333' => [2333, 0, 2683],
]);

it('seeds Rak Umum and Kulkas owned by the manager', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Showcase::query()->where('code', 'RAK-UMUM')->value('cold_fee'))->toBe(0)
        ->and(Showcase::query()->where('code', 'KULKAS')->value('cold_fee'))->toBe(500)
        ->and(Showcase::query()->with('owner')->get()->pluck('owner.name')->unique()->all())->toBe(['Pengelola']);
})->skip(fn () => false);

it('creates one placement per selected showcase; Kulkas uses its cold fee', function () {
    $supplier = Supplier::factory()->create();
    $rak = rakUmum();
    $fridge = kulkas();

    $this->actingAs(admin())->post(route('products.store'), [
        'supplier_id' => $supplier->id, 'name' => 'Es Teh Botol', 'purchase_price' => 4000, 'showcases' => [$rak->id, $fridge->id],
    ])->assertRedirect();

    $product = Product::query()->where('name', 'Es Teh Botol')->firstOrFail();
    $prices = $product->placements()->with('showcase', 'product')->get()->mapWithKeys(fn (Placement $p) => [$p->showcase->code => $p->sellingPrice()]);

    expect($prices->all())->toBe(['RAK-UMUM' => 4600, 'KULKAS' => 5100]);
});

it('rejects a second active placement for the same product and showcase', function () {
    $placement = placementWithStock(stock: 0);

    $this->actingAs(admin())->post(route('placements.store', $placement->product_id), ['showcase_id' => $placement->showcase_id])
        ->assertSessionHasErrors('showcase_id');

    expect(fn () => Placement::query()->create([
        'product_id' => $placement->product_id, 'showcase_id' => $placement->showcase_id, 'starts_at' => now(), 'status' => PlacementStatus::Active,
    ]))->toThrow(QueryException::class);
});

it('cannot deactivate a showcase with stock or active placements', function () {
    $placement = placementWithStock(stock: 3);
    $showcase = $placement->showcase;

    $this->actingAs(admin())->put(route('showcases.update', $showcase), [
        'code' => $showcase->code, 'name' => $showcase->name, 'cold_fee' => 0, 'status' => 'inactive',
    ])->assertSessionHasErrors('status');
});

it('lets dosen add new master data but not edit existing data or prices', function () {
    $dosen = dosen();
    $supplier = Supplier::factory()->create();

    $this->actingAs($dosen)->post(route('suppliers.store'), ['name' => 'UMKM Baru', 'type' => 'external'])->assertRedirect();
    $this->actingAs($dosen)->post(route('products.store'), [
        'supplier_id' => $supplier->id, 'name' => 'Keripik', 'purchase_price' => 3000, 'showcases' => [rakUmum()->id],
    ])->assertRedirect();

    $product = Product::query()->where('name', 'Keripik')->firstOrFail();
    $this->actingAs($dosen)->get(route('suppliers.edit', $supplier))->assertForbidden();
    $this->actingAs($dosen)->put(route('products.update', $product), ['name' => 'X', 'purchase_price' => 1, 'status' => 'active'])->assertForbidden();
});

it('forbids dosen from creating placements for their own supplier', function () {
    $dosen = dosen(['identity_number' => '0011223344']);
    $own = Supplier::factory()->create(['type' => 'civitas', 'identity_number' => '0011223344']);

    $this->actingAs($dosen)->post(route('products.store'), [
        'supplier_id' => $own->id, 'name' => 'Kue Dosen', 'purchase_price' => 3000, 'showcases' => [rakUmum()->id],
    ])->assertForbidden();
});

it('hides purchase price and markup from the cashier', function () {
    placementWithStock(4321, stock: 5);

    $this->actingAs(kasir())->get(route('products.index'))->assertForbidden();
    $this->actingAs(kasir())->get(route('pos.index'))->assertOk()
        ->assertDontSee('purchase_price')
        ->assertDontSee('markup_unit');
});

it('audits purchase price changes with before and after values', function () {
    $placement = placementWithStock(5000, stock: 0);

    $this->actingAs(admin())->put(route('products.update', $placement->product), [
        'name' => $placement->product->name, 'purchase_price' => 5500, 'status' => 'active',
    ])->assertRedirect();

    $log = AuditLog::query()->where('action', 'product.purchase_price_changed')->firstOrFail();
    expect($log->before)->toBe(['purchase_price' => 5000])->and($log->after)->toBe(['purchase_price' => 5500]);
});

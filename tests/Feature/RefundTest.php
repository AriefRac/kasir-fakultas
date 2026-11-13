<?php

use App\Enums\RefundStatus;
use App\Enums\TransactionStatus;
use App\Models\Refund;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('lets a cashier request refunds only for their own transactions; admin for all', function () {
    $placement = placementWithStock(stock: 10);
    $mine = kasir();
    $other = kasir();
    $transaction = sell($other, [[$placement, 2]]);
    $item = $transaction->items->first();
    $payload = ['items' => [$item->id => ['qty' => 1]], 'reason' => 'Basi'];

    $this->actingAs($mine)->post(route('refunds.store', $transaction), $payload)->assertForbidden();
    $this->actingAs($other)->post(route('refunds.store', $transaction), $payload)->assertRedirect();
    $this->actingAs(admin())->post(route('refunds.store', $transaction), $payload)->assertRedirect();

    expect(Refund::query()->count())->toBe(2);
});

it('rejects refund qty above the remaining qty and values it at the snapshot selling price', function () {
    $placement = placementWithStock(5000, stock: 10);
    $kasir = kasir();
    $transaction = sell($kasir, [[$placement, 2]]);
    $item = $transaction->items->first();

    $this->actingAs($kasir)->post(route('refunds.store', $transaction), ['items' => [$item->id => ['qty' => 3]], 'reason' => 'x'])
        ->assertSessionHasErrors("items.{$item->id}.qty");

    $placement->product->update(['purchase_price' => 9000]);
    $this->actingAs($kasir)->post(route('refunds.store', $transaction), ['items' => [$item->id => ['qty' => 2]], 'reason' => 'Basi'])->assertRedirect();
    expect(Refund::query()->firstOrFail()->total)->toBe(11500);
});

it('is decided only by dosen and restocks only checked items', function () {
    $a = placementWithStock(5000, stock: 10);
    $b = placementWithStock(3000, stock: 10);
    $kasir = kasir();
    $transaction = sell($kasir, [[$a, 2], [$b, 1]]);
    [$itemA, $itemB] = [$transaction->items->firstWhere('placement_id', $a->id), $transaction->items->firstWhere('placement_id', $b->id)];

    $this->actingAs($kasir)->post(route('refunds.store', $transaction), [
        'items' => [$itemA->id => ['qty' => 1, 'restock' => '1'], $itemB->id => ['qty' => 1]], 'reason' => 'Salah ambil',
    ]);
    $refund = Refund::query()->firstOrFail();

    $this->actingAs(admin())->post(route('refunds.decide', $refund), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs(dosen())->post(route('refunds.decide', $refund), ['decision' => 'approve'])->assertRedirect();

    expect($refund->refresh()->status)->toBe(RefundStatus::Approved)
        ->and($itemA->refresh()->qty_refunded)->toBe(1)
        ->and($transaction->refresh()->status)->toBe(TransactionStatus::PartiallyRefunded)
        ->and($a->refresh()->stock)->toBe(9)
        ->and($b->refresh()->stock)->toBe(9);
});

it('marks the transaction fully refunded and records the admin transfer with proof', function () {
    Storage::fake('local');
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $transaction = sell($kasir, [[$placement, 1]]);
    $item = $transaction->items->first();
    $this->actingAs($kasir)->post(route('refunds.store', $transaction), ['items' => [$item->id => ['qty' => 1]], 'reason' => 'Rusak']);
    $refund = Refund::query()->firstOrFail();
    $this->actingAs(dosen())->post(route('refunds.decide', $refund), ['decision' => 'approve']);

    expect($transaction->refresh()->status)->toBe(TransactionStatus::Refunded);

    $this->actingAs(admin())->post(route('refunds.pay', $refund), ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertRedirect();
    expect($refund->refresh()->status)->toBe(RefundStatus::Paid)->and($refund->proof_path)->not->toBeNull();
});

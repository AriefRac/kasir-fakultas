<?php

use App\Enums\CheckoutStatus;
use App\Enums\OverpaymentStatus;
use App\Enums\PaymentMode;
use App\Models\AuditLog;
use App\Models\Overpayment;
use App\Models\PosCheckout;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\Settings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

it('locks prices on Bayar and blocks a second open checkout with 409', function () {
    $placement = placementWithStock(5000, stock: 10);
    $kasir = kasir();

    $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 2, 'price' => 1]]])
        ->assertCreated()
        ->assertJsonPath('checkout.total', 10000)
        ->assertJsonMissingPath('checkout.items.0.purchase_price')
        ->assertJsonMissingPath('checkout.items.0.commission_unit')
        ->assertJsonMissingPath('checkout.items.0.supplier_net_unit');

    $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 1]]])->assertStatus(409);
});

it('rejects Bayar when qty exceeds stock unless negative stock is allowed', function () {
    $placement = placementWithStock(stock: 2);
    $kasir = kasir();

    $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 3]]])->assertUnprocessable();

    app(Settings::class)->update(['allow_negative_stock' => true], admin());
    $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 3]]])->assertCreated();
});

it('saves a LUNAS transaction with sequential numbers, the PRD 5.3 snapshot and stock deduction', function () {
    $risoles = placementWithStock(7000, rakUmum(), 10);
    $esTeh = placementWithStock(4000, kulkas(), 1);
    $kasir = kasir();
    $columns = ['base_selling_price', 'commission_bp', 'commission_unit', 'supplier_net_unit', 'cold_fee', 'final_selling_price', 'qty', 'subtotal', 'is_cold'];

    $first = sell($kasir, [[$risoles, 2], [$esTeh, 1]]);
    $second = sell($kasir, [[$risoles, 1]]);

    $date = now()->format('Ymd');
    expect($first->number)->toBe("TRX-{$date}-0001")
        ->and($second->number)->toBe("TRX-{$date}-0002")
        ->and($first->total)->toBe(18500)
        ->and($first->items->firstWhere('placement_id', $risoles->id)->only($columns))
        ->toBe(['base_selling_price' => 7000, 'commission_bp' => 1500, 'commission_unit' => 1050, 'supplier_net_unit' => 5950, 'cold_fee' => 0, 'final_selling_price' => 7000, 'qty' => 2, 'subtotal' => 14000, 'is_cold' => false])
        ->and($first->items->firstWhere('placement_id', $esTeh->id)->only($columns))
        ->toBe(['base_selling_price' => 4000, 'commission_bp' => 1500, 'commission_unit' => 600, 'supplier_net_unit' => 3400, 'cold_fee' => 500, 'final_selling_price' => 4500, 'qty' => 1, 'subtotal' => 4500, 'is_cold' => true])
        ->and($risoles->refresh()->stock)->toBe(7)
        ->and($esTeh->refresh()->stock)->toBe(0);
});

it('ignores price changes made after Bayar', function () {
    $placement = placementWithStock(5000, stock: 5);
    $kasir = kasir();
    $service = app(CheckoutService::class);

    $checkout = $service->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $placement->product->update(['base_selling_price' => 9000]);
    $transaction = $service->confirm($checkout, $kasir, PaymentMode::Exact);

    expect($transaction->total)->toBe(5000)->and($transaction->items->first()->base_selling_price)->toBe(5000);
});

it('keeps the commission locked at Bayar even if a new commission is approved before confirmation', function () {
    $placement = placementWithStock(5000, stock: 5);
    $kasir = kasir();
    $service = app(CheckoutService::class);
    $checkout = $service->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);

    $settings = app(Settings::class);
    $settings->decideChange($settings->requestCommissionChange(2000, admin(), 'Naik'), dosen(), true, null);
    $transaction = $service->confirm($checkout, $kasir, PaymentMode::Exact);

    expect($transaction->items->first()->only(['commission_bp', 'commission_unit', 'supplier_net_unit']))
        ->toBe(['commission_bp' => 1500, 'commission_unit' => 750, 'supplier_net_unit' => 4250])
        ->and($placement->fresh()->pricing()['commission_unit'])->toBe(1000);
});

it('never sends commission or supplier net to the cashier', function () {
    $placement = placementWithStock(4321, stock: 5);
    $kasir = kasir();
    $hidden = ['commission', 'supplier_net', 'Komisi', 'Hak supplier', 'Rp648', 'Rp3.673', '3.673'];

    $open = $this->actingAs($kasir)->postJson(route('pos.open'), ['items' => [['placement_id' => $placement->id, 'qty' => 1]]])->assertCreated();
    foreach (['commission', 'supplier_net', '3673', '648'] as $needle) {
        expect($open->getContent())->not->toContain($needle);
    }
    $transaction = app(CheckoutService::class)->confirm(PosCheckout::query()->findOrFail($open->json('checkout.id')), $kasir, PaymentMode::Exact);

    foreach ([route('pos.index'), route('pos.receipt', $transaction), route('transactions.index'), route('transactions.show', $transaction)] as $url) {
        $response = $this->actingAs($kasir)->get($url)->assertOk();
        foreach ($hidden as $needle) {
            $response->assertDontSee($needle, false);
        }
    }
    $this->actingAs(admin())->get(route('transactions.show', $transaction))->assertOk()->assertSee('Komisi')->assertSee('Rp648')->assertSee('Rp3.673');
});

it('confirms still when stock has gone negative after Bayar', function () {
    $placement = placementWithStock(stock: 1);
    $service = app(CheckoutService::class);
    $a = kasir();
    $b = kasir();

    $ca = $service->open($a, [['placement_id' => $placement->id, 'qty' => 1]]);
    $cb = $service->open($b, [['placement_id' => $placement->id, 'qty' => 1]]);
    $service->confirm($ca, $a, PaymentMode::Exact);
    $service->confirm($cb, $b, PaymentMode::Exact);

    expect($placement->refresh()->stock)->toBe(-1);
});

it('confirms a payment without any reference number and ignores one if sent', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $first = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);

    $this->actingAs($kasir)->postJson(route('pos.confirm', $first), ['mode' => 'exact', 'payments' => [['amount' => 5000]]])->assertOk();

    $second = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $this->actingAs($kasir)->postJson(route('pos.confirm', $second), ['mode' => 'exact', 'payments' => [['amount' => 5000, 'reference_number' => '777777']]])->assertOk();

    expect(Transaction::query()->count())->toBe(2)
        ->and(Schema::hasColumn('payments', 'reference_number'))->toBeFalse()
        ->and(Schema::hasColumn('payments', 'duplicate_approved_by'))->toBeFalse()
        ->and(Schema::hasColumn('pos_checkouts', 'reference_number'))->toBeFalse()
        ->and(Route::has('pos.index'))->toBeTrue()
        ->and(Gate::has('approve-duplicate-reference'))->toBeFalse();
});

it('accepts two identical amounts in a row without asking for an admin', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();

    sell($kasir, [[$placement, 1]], [['amount' => 5000]]);
    sell($kasir, [[$placement, 1]], [['amount' => 5000]]);

    expect(Transaction::query()->count())->toBe(2)->and(AuditLog::query()->where('action', 'payment.duplicate_approved')->exists())->toBeFalse();
});

it('saves Nominal Pas without an overpayment and rejects it when the sum is not the total', function () {
    $placement = placementWithStock(5000, stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $url = route('pos.confirm', $checkout);

    $this->actingAs($kasir)->postJson($url, ['mode' => 'exact', 'payments' => [['amount' => 6000]]])->assertUnprocessable()->assertJsonValidationErrors('payments');
    $this->actingAs($kasir)->postJson($url, ['mode' => 'exact', 'payments' => [['amount' => 4000]]])->assertUnprocessable()->assertJsonValidationErrors('payments');
    $this->actingAs($kasir)->postJson($url, ['mode' => 'exact'])->assertOk();

    $transaction = Transaction::query()->firstOrFail();
    expect($transaction->payments->pluck('amount')->all())->toBe([5000])
        ->and(Overpayment::query()->count())->toBe(0);
});

it('records Nominal Kelebihan with the received amount and the excess as an open overpayment', function () {
    $placement = placementWithStock(18500, stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $url = route('pos.confirm', $checkout);

    $this->actingAs($kasir)->postJson($url, ['mode' => 'overpaid', 'received_amount' => 18500])->assertUnprocessable()->assertJsonValidationErrors('received_amount');
    $this->actingAs($kasir)->postJson($url, ['mode' => 'overpaid', 'received_amount' => 15000])->assertUnprocessable()->assertJsonValidationErrors('received_amount');
    $this->actingAs($kasir)->postJson($url, ['mode' => 'overpaid'])->assertUnprocessable()->assertJsonValidationErrors('received_amount');
    $this->actingAs($kasir)->postJson($url, ['mode' => 'overpaid', 'received_amount' => 20000, 'total' => 1])->assertOk();

    $transaction = Transaction::query()->firstOrFail();
    $overpayment = $transaction->overpayment;
    expect($transaction->total)->toBe(18500)
        ->and($transaction->payments->pluck('amount')->all())->toBe([20000])
        ->and($overpayment->received_amount)->toBe(20000)
        ->and($overpayment->excess_amount)->toBe(1500)
        ->and($overpayment->status)->toBe(OverpaymentStatus::Open);
});

it('accepts a second payment for the rest when the buyer underpaid', function () {
    $placement = placementWithStock(2500, stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $url = route('pos.confirm', $checkout);

    $this->actingAs($kasir)->postJson($url, ['mode' => 'exact', 'payments' => [['amount' => 2300]]])->assertJsonValidationErrors('payments');
    $this->actingAs($kasir)->postJson($url, ['mode' => 'exact', 'payments' => [['amount' => 2300], ['amount' => 200]]])->assertOk();

    expect(Transaction::query()->firstOrFail()->payments->pluck('amount')->all())->toBe([2300, 200])
        ->and(Overpayment::query()->count())->toBe(0);
});

it('rejects a missing or unknown payment mode', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);

    $this->actingAs($kasir)->postJson(route('pos.confirm', $checkout), ['payments' => [['amount' => 5000]]])->assertJsonValidationErrors('mode');
    $this->actingAs($kasir)->postJson(route('pos.confirm', $checkout), ['mode' => 'lebih'])->assertJsonValidationErrors('mode');
});

it('requires a reason to cancel after Bayar and logs the cart', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 2]]);

    $this->actingAs($kasir)->postJson(route('pos.cancel', $checkout), ['reason' => ''])->assertJsonValidationErrors('reason');
    $this->actingAs($kasir)->postJson(route('pos.cancel', $checkout), ['reason' => 'Pembeli batal', 'reference_number' => '445566'])->assertOk();

    $log = AuditLog::query()->where('action', 'pos.cancelled')->firstOrFail();
    expect($checkout->refresh()->status)->toBe(CheckoutStatus::Cancelled)
        ->and($log->after['total'])->toBe(10000)
        ->and($log->after)->not->toHaveKey('reference_number')
        ->and($log->after['items'][0]['qty'])->toBe(2)
        ->and($log->user_id)->toBe($kasir->id)
        ->and(Transaction::query()->count())->toBe(0);
});

it('shows a receipt with number and showcase but no reference number or base price', function () {
    $placement = placementWithStock(4000, kulkas(), 3);
    $kasir = kasir();
    $transaction = sell($kasir, [[$placement, 1]], [['amount' => 4500]]);

    $this->actingAs($kasir)->get(route('pos.receipt', $transaction))->assertOk()
        ->assertSee($transaction->number)
        ->assertSee($placement->product->name.' · Kulkas (dingin)')
        ->assertDontSee('Ref.')
        ->assertDontSee('Rp4.000');
});

it('lets a cashier see only their own history; recap is for admin and dosen', function () {
    $placement = placementWithStock(stock: 5);
    $mine = kasir();
    $other = kasir();
    $own = sell($mine, [[$placement, 1]]);
    $theirs = sell($other, [[$placement, 1]]);

    $this->actingAs($mine)->get(route('transactions.index'))->assertSee($own->number)->assertDontSee($theirs->number);
    $this->actingAs($mine)->get(route('transactions.show', $theirs))->assertForbidden();
    $this->actingAs($mine)->get(route('cashier-recap'))->assertForbidden();
    $this->actingAs(dosen())->get(route('cashier-recap'))->assertOk()->assertSee($mine->name);
});

it('flags transactions served by admin and self supplied goods', function () {
    $kasir = kasir(['identity_number' => '2210001']);
    $own = placementWithStock(stock: 5, supplier: Supplier::factory()->create(['type' => 'civitas', 'identity_number' => '2210001']));

    $selfSale = sell($kasir, [[$own, 1]]);
    $adminSale = sell(admin(), [[$own, 1]]);

    expect($selfSale->self_supplied)->toBeTrue()->and($selfSale->served_by_admin)->toBeFalse()
        ->and($adminSale->served_by_admin)->toBeTrue();
    expect(PosCheckout::query()->where('status', 'open')->count())->toBe(0);
});

it('stores an optional note for a recreated transaction and shows it on the detail page', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $service = app(CheckoutService::class);
    $note = 'Dibuat ulang: laptop mati sebelum struk tampil, pembeli bayar 10.15';

    $tooLong = $service->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $this->actingAs($kasir)->postJson(route('pos.confirm', $tooLong), ['mode' => 'exact', 'note' => str_repeat('a', 501)])->assertJsonValidationErrors('note');
    $this->actingAs($kasir)->postJson(route('pos.confirm', $tooLong), ['mode' => 'exact', 'note' => '  '.$note.'  '])->assertOk();
    $withNote = Transaction::query()->latest('id')->firstOrFail();

    $plain = sell($kasir, [[$placement, 1]]);

    expect($withNote->note)->toBe($note)->and($plain->note)->toBeNull();
    foreach ([admin(), dosen(), $kasir] as $user) {
        $this->actingAs($user)->get(route('transactions.show', $withNote))->assertOk()->assertSee($note);
    }
    expect(AuditLog::query()->where('action', 'payment.confirmed')->where('auditable_id', (string) $withNote->id)->value('after'))->toMatchArray(['note' => $note]);
});

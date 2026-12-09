<?php

use App\Enums\CheckoutStatus;
use App\Models\AuditLog;
use App\Models\Overpayment;
use App\Models\PosCheckout;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\Settings;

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
    $transaction = $service->confirm($checkout, $kasir, [['amount' => 5000, 'reference_number' => '123456']]);

    expect($transaction->total)->toBe(5000)->and($transaction->items->first()->base_selling_price)->toBe(5000);
});

it('keeps the commission locked at Bayar even if a new commission is approved before confirmation', function () {
    $placement = placementWithStock(5000, stock: 5);
    $kasir = kasir();
    $service = app(CheckoutService::class);
    $checkout = $service->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);

    $settings = app(Settings::class);
    $settings->decideChange($settings->requestCommissionChange(2000, admin(), 'Naik'), dosen(), true, null);
    $transaction = $service->confirm($checkout, $kasir, [['amount' => 5000, 'reference_number' => '123457']]);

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
    $transaction = app(CheckoutService::class)->confirm(PosCheckout::query()->findOrFail($open->json('checkout.id')), $kasir, [['amount' => 4321, 'reference_number' => '123458']]);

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
    $service->confirm($ca, $a, [['amount' => $ca->total, 'reference_number' => '111111']]);
    $service->confirm($cb, $b, [['amount' => $cb->total, 'reference_number' => '222222']]);

    expect($placement->refresh()->stock)->toBe(-1);
});

it('rejects a reference used in the last 90 days unless an admin approves', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $admin = admin(['username' => 'adminpos']);
    sell($kasir, [[$placement, 1]], [['amount' => 5000, 'reference_number' => '777777']]);

    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $url = route('pos.confirm', $checkout);

    $this->actingAs($kasir)->postJson($url, ['payments' => [['amount' => 5000, 'reference_number' => '777777']]])
        ->assertUnprocessable()->assertJsonValidationErrors('duplicate_reference');
    $this->actingAs($kasir)->postJson($url, ['payments' => [['amount' => 5000, 'reference_number' => '777777']], 'admin_login' => 'adminpos', 'admin_password' => 'salah'])
        ->assertJsonValidationErrors('admin_login');
    $this->actingAs($kasir)->postJson($url, ['payments' => [['amount' => 5000, 'reference_number' => '777777']], 'admin_login' => 'adminpos', 'admin_password' => 'password'])
        ->assertOk();

    expect(AuditLog::query()->where('action', 'payment.duplicate_approved')->where('user_id', $admin->id)->exists())->toBeTrue();
});

it('rejects references with the wrong number of digits', function () {
    $placement = placementWithStock(stock: 5);
    $kasir = kasir();
    $checkout = app(CheckoutService::class)->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);

    $this->actingAs($kasir)->postJson(route('pos.confirm', $checkout), ['payments' => [['amount' => 5000, 'reference_number' => '12345']]])
        ->assertJsonValidationErrors('payments.0.reference_number');
});

it('needs a second payment when underpaid and records overpayment', function () {
    $placement = placementWithStock(2500, stock: 5);
    $kasir = kasir();
    $service = app(CheckoutService::class);

    $checkout = $service->open($kasir, [['placement_id' => $placement->id, 'qty' => 1]]);
    $this->actingAs($kasir)->postJson(route('pos.confirm', $checkout), ['payments' => [['amount' => 2300, 'reference_number' => '300001']]])
        ->assertJsonValidationErrors('payments');
    $this->actingAs($kasir)->postJson(route('pos.confirm', $checkout), ['payments' => [
        ['amount' => 2300, 'reference_number' => '300001'], ['amount' => 200, 'reference_number' => '300002'],
    ]])->assertOk();
    expect(Transaction::query()->firstOrFail()->payments)->toHaveCount(2);

    $over = sell($kasir, [[$placement, 1]], [['amount' => 3000, 'reference_number' => '300003']]);
    expect(Overpayment::query()->where('transaction_id', $over->id)->value('amount'))->toBe(500);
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
        ->and($log->after['reference_number'])->toBe('445566')
        ->and($log->after['items'][0]['qty'])->toBe(2)
        ->and($log->user_id)->toBe($kasir->id)
        ->and(Transaction::query()->count())->toBe(0);
});

it('shows a receipt with number, showcase and reference but no purchase price', function () {
    $placement = placementWithStock(4000, kulkas(), 3);
    $kasir = kasir();
    $transaction = sell($kasir, [[$placement, 1]], [['amount' => 4500, 'reference_number' => '654321']]);

    $this->actingAs($kasir)->get(route('pos.receipt', $transaction))->assertOk()
        ->assertSee($transaction->number)
        ->assertSee($placement->product->name.' · Kulkas (dingin)')
        ->assertSee('654321')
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

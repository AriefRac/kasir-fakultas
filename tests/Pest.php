<?php

use App\Enums\MutationStatus;
use App\Enums\PaymentMode;
use App\Models\BankMutation;
use App\Models\Payment;
use App\Models\Placement;
use App\Models\Product;
use App\Models\ReconciliationDay;
use App\Models\Showcase;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\ReconciliationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

function admin(array $attributes = []): User
{
    return User::factory()->admin()->create($attributes);
}

function dosen(array $attributes = []): User
{
    return User::factory()->dosen()->create($attributes);
}

function kasir(array $attributes = []): User
{
    return User::factory()->kasir()->create($attributes);
}

function rakUmum(): Showcase
{
    return Showcase::query()->where('code', 'RAK-UMUM')->first()
        ?? Showcase::factory()->create(['code' => 'RAK-UMUM', 'name' => 'Rak Umum']);
}

function kulkas(int $coldFee = 500): Showcase
{
    return Showcase::query()->where('code', 'KULKAS')->first()
        ?? Showcase::factory()->fridge($coldFee)->create(['code' => 'KULKAS', 'name' => 'Kulkas']);
}

/**
 * Penempatan dengan stok awal lewat StockService (invarian stok terjaga).
 */
function placementWithStock(int $baseSellingPrice = 5000, ?Showcase $showcase = null, int $stock = 10, ?Supplier $supplier = null, ?Product $product = null): Placement
{
    $supplier ??= $product?->supplier ?? Supplier::factory()->withBank()->create();
    $showcase ??= rakUmum();
    $product ??= Product::factory()->for($supplier)->create(['base_selling_price' => $baseSellingPrice]);
    $placement = Placement::factory()->for($product)->for($showcase)->create();
    if ($stock > 0) {
        app(StockService::class)->receive($supplier, [['placement_id' => $placement->id, 'qty' => $stock]], User::factory()->admin()->create());
    }

    return $placement->refresh();
}

/**
 * Jual lewat alur POS lengkap: Bayar lalu Nominal Pas, atau Nominal Kelebihan jika jumlah pembayaran > total.
 *
 * @param  list<array{0: Placement, 1: int}>  $lines
 * @param  list<array{amount:int}>|null  $payments
 */
function sell(User $cashier, array $lines, ?array $payments = null): Transaction
{
    $service = app(CheckoutService::class);
    $checkout = $service->open($cashier, array_map(fn ($l) => ['placement_id' => $l[0]->id, 'qty' => $l[1]], $lines));
    if ($payments === null) {
        return $service->confirm($checkout, $cashier, PaymentMode::Exact);
    }
    $received = array_sum(array_column($payments, 'amount'));

    return $received > $checkout->total
        ? $service->confirm($checkout, $cashier, PaymentMode::Overpaid, $received, $payments)
        : $service->confirm($checkout, $cashier, PaymentMode::Exact, null, $payments);
}

/**
 * Mutasi GoPay (seolah hasil impor CSV) yang belum terhubung ke pembayaran.
 */
function bankMutation(int $amount, Carbon|string $occurredAt, ?User $creator = null): BankMutation
{
    $occurredAt = Carbon::parse($occurredAt);

    return BankMutation::query()->create([
        'date' => $occurredAt->toDateString(),
        'occurred_at' => $occurredAt,
        'amount' => $amount,
        'source' => BankMutation::SOURCE_CSV,
        'status' => MutationStatus::Unidentified,
        'created_by' => ($creator ?? admin())->id,
    ]);
}

/**
 * Buat mutasi sebesar pembayaran pada waktu yang sama lalu cocokkan manual.
 */
function matchWithMutation(Payment $payment, User $admin): void
{
    app(ReconciliationService::class)->matchManually($payment, bankMutation($payment->amount, $payment->confirmed_at, $admin), $admin);
}

/**
 * Rekonsiliasi semua tanggal dalam rentang: setiap pembayaran yang belum dicek mendapat mutasi
 * bernominal dan berwaktu sama, autoMatch memasangkannya, lalu hari ditutup.
 */
function reconcileRange(Carbon $from, Carbon $to, User $admin): void
{
    $service = app(ReconciliationService::class);
    for ($date = $from->copy()->startOfDay(); $date->lte($to); $date->addDay()) {
        $day = $service->day($date);
        if ($day->status->value === 'closed') {
            continue;
        }
        foreach (Payment::query()->whereDate('confirmed_at', $date)->where('recon_status', 'unreconciled')->get() as $payment) {
            bankMutation($payment->amount, $payment->confirmed_at, $admin);
        }
        $service->autoMatch($date->copy()->startOfDay(), $date->copy()->endOfDay(), $admin);
        $day = $service->day($date);
        $service->setMerchantTotal($day, $day->system_total, $admin);
        $service->close(ReconciliationDay::query()->findOrFail($day->id), $admin);
    }
}

<?php

use App\Models\Payout;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PayoutService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;

/*
| Data demo (task 16): minggu pencairan terakhir yang sudah selesai berisi penjualan contoh
| PRD 5.4, sehingga setelah semua pembayaran direkonsiliasi, draf pencairannya menghasilkan
| angka yang sama dengan PRD 5.4.
*/

dataset('seed moments', [
    'Senin siang' => ['2026-10-26 12:00:00'],
    'Jumat pagi setelah cutoff' => ['2026-10-23 09:00:00'],
    'Kamis malam' => ['2026-10-29 21:00:00'],
]);

it('seeds the last finished payout week with the PRD 5.4 sales', function (string $now) {
    Carbon::setTestNow($now);
    $this->seed(DatabaseSeeder::class);

    $cutoff = Carbon::parse($now)->isFriday() ? Carbon::parse($now)->startOfDay() : Carbon::parse($now)->previous(Carbon::FRIDAY);
    $from = $cutoff->copy()->subDays(7);
    $to = $cutoff->copy()->subDay();
    $admin = User::query()->where('username', 'admin')->firstOrFail();

    Carbon::setTestNow($cutoff->copy()->setTime(7, 0));
    reconcileRange($from, $to, $admin);
    $period = app(PayoutService::class)->generate($cutoff->copy()->setTime(0, 5));
    $net = fn (string $code): int => Payout::query()->where('payout_period_id', $period->id)
        ->where('supplier_id', Supplier::query()->where('code', $code)->value('id'))->value('net');

    expect($period->starts_at->toDateString())->toBe($from->toDateString())
        ->and($net('SUP-001'))->toBe(595000)
        ->and($net('SUP-002'))->toBe(272000)
        ->and($net('SUP-003'))->toBe(425000)
        ->and($period->managerPayout()->value('net'))->toBe(253000)
        ->and($period->summary['commission'])->toBe(228000)
        ->and($period->summary['cold_fee'])->toBe(25000)
        ->and($period->summary['qris_in'])->toBe(1545000)
        ->and($period->summary['balanced'])->toBeTrue()
        ->and(Transaction::query()->where('paid_at', '>', Carbon::parse($now))->exists())->toBeFalse();
    Carbon::setTestNow();
})->with('seed moments');

it('adds current-week demo sales outside the example period', function () {
    Carbon::setTestNow('2026-10-26 18:00:00');
    $this->seed(DatabaseSeeder::class);

    expect(Transaction::query()->where('paid_at', '>=', '2026-10-23 00:00:00')->count())->toBeGreaterThan(0)
        ->and(Transaction::query()->where('paid_at', '<', '2026-10-16 00:00:00')->count())->toBe(0);
    Carbon::setTestNow();
});

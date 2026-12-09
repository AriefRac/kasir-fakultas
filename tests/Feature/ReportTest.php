<?php

use App\Services\PayoutService;
use App\Services\ReportService;
use App\Services\Settings;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

it('exports CSV with BOM, the configured separator, plain numbers and ISO dates', function () {
    Carbon::setTestNow('2026-10-23 14:05:00');
    $placement = placementWithStock(4000, kulkas(), 5);
    sell(kasir(), [[$placement, 2]], [['amount' => 9000]]);

    $response = $this->actingAs(admin())->get(route('reports.download', ['LAP-01', 'from' => '2026-10-23', 'to' => '2026-10-23', 'format' => 'csv']));
    $response->assertOk();
    $csv = $response->streamedContent();

    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($csv)->toContain('No. transaksi;Waktu;Kasir')
        ->and($csv)->toContain(';2026-10-23 14:05:00;')
        ->and($csv)->toContain(';4500;9000;Lunas')
        ->not->toContain('No. referensi')
        ->and($csv)->not->toContain('Rp');
    expect($response->headers->get('content-disposition'))->toContain('LAP-01_penjualan_semua-20261023-20261023_20261023.csv');

    app(Settings::class)->update(['csv_separator' => ','], admin());
    $comma = $this->actingAs(admin())->get(route('reports.download', ['LAP-01', 'from' => '2026-10-23', 'to' => '2026-10-23', 'format' => 'csv']))->streamedContent();
    expect($comma)->toContain('No. transaksi,Waktu,Kasir');
});

it('allows the cashier only their own LAP-01 without cost columns', function () {
    $placement = placementWithStock(4321, stock: 5);
    $mine = kasir();
    $other = kasir();
    $own = sell($mine, [[$placement, 1]]);
    $theirs = sell($other, [[$placement, 1]]);

    $csv = $this->actingAs($mine)->get(route('reports.download', ['LAP-01', 'format' => 'csv', 'cashier' => $other->id]))->streamedContent();
    expect($csv)->toContain($own->number)->not->toContain($theirs->number)
        ->toContain(';4321;')
        ->not->toContain(';648;')
        ->not->toContain(';3673;');

    foreach (['LAP-02', 'LAP-03', 'LAP-04', 'LAP-08', 'LAP-09'] as $code) {
        $this->actingAs($mine)->get(route('reports.download', [$code, 'format' => 'csv']))->assertForbidden();
    }
});

it('reads LAP-03/04 for approved periods from the payout snapshot and marks drafts', function () {
    Carbon::setTestNow('2026-10-19 10:00:00');
    $placement = placementWithStock(5000, rakUmum(), 10);
    sell(kasir(), [[$placement, 2]]);
    $admin = admin();
    Carbon::setTestNow('2026-10-23 07:00:00');
    reconcileRange(Carbon::parse('2026-10-16'), Carbon::parse('2026-10-22'), $admin);
    $service = app(PayoutService::class);
    $period = $service->generate(Carbon::parse('2026-10-23 00:05'));
    $reports = app(ReportService::class);

    expect($reports->build('LAP-03', ['period' => $period->id], $admin)['draft'])->toBeTrue();

    $service->submit($period, $admin);
    $service->decide($period->refresh(), dosen(), true, null);
    $placement->product->update(['base_selling_price' => 9999]);

    $recap = $reports->build('LAP-03', ['period' => $period->id], $admin);
    $slip = $reports->build('LAP-04', ['period' => $period->id, 'supplier' => $placement->product->supplier_id], $admin);
    expect($recap['draft'])->toBeFalse()
        ->and(collect($recap['rows'])->firstWhere('type', 'Supplier')['amount'])->toBe(8500)
        ->and($slip['rows'][0]['purchase_price'])->toBe(4250)
        ->and($reports->filename($slip, 'pdf'))->toBe('LAP-04_slip-supplier_'.$placement->product->supplier->code.'_20261023.pdf');

    $this->actingAs($admin)->get(route('reports.download', ['LAP-03', 'period' => $period->id, 'format' => 'pdf']))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('renders every report as PDF for admin', function (string $code) {
    $placement = placementWithStock(stock: 5);
    sell(kasir(), [[$placement, 1]]);

    $this->actingAs(admin())->get(route('reports.download', [$code, 'format' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
})->with(['LAP-01', 'LAP-02', 'LAP-08']);

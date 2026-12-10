<?php

use App\Models\PayoutPeriod;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PayoutService;
use App\Services\ReconciliationService;
use App\Services\ReportService;
use App\Services\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

afterEach(fn () => Carbon::setTestNow());

/**
 * Contoh PRD 5.4 untuk laporan: penjualan 19 Okt 2026, periode PCR-20261023 (draf).
 *
 * @return array{period: PayoutPeriod, suppliers: array<string, Supplier>, admin: User}
 */
function reportExamplePeriod(): array
{
    Carbon::setTestNow('2026-10-15 08:00:00');
    $admin = admin();
    $kasir = kasir();
    $suppliers = ['A' => Supplier::factory()->withBank()->create(['name' => 'Supplier A']), 'B' => Supplier::factory()->withBank()->create(['name' => 'Supplier B']), 'C' => Supplier::factory()->withBank()->create(['name' => 'Supplier C'])];
    $risoles = placementWithStock(7000, rakUmum(), 200, $suppliers['A']);
    $esTehKulkas = placementWithStock(4000, kulkas(), 100, $suppliers['B']);
    $esTehRak = placementWithStock(4000, rakUmum(), 100, product: Product::query()->find($esTehKulkas->product_id));
    $brownies = placementWithStock(10000, rakUmum(), 100, $suppliers['C']);
    $risoles->product->update(['name' => 'Risoles']);
    $esTehKulkas->product->update(['name' => 'Es Teh Botol']);
    $brownies->product->update(['name' => 'Brownies']);

    Carbon::setTestNow('2026-10-19 10:00:00');
    sell($kasir, [[$risoles->refresh(), 100]]);
    sell($kasir, [[$esTehKulkas->refresh(), 50]]);
    sell($kasir, [[$esTehRak->refresh(), 30]]);
    sell($kasir, [[$brownies->refresh(), 50]]);

    Carbon::setTestNow('2026-10-23 07:00:00');
    reconcileRange(Carbon::parse('2026-10-16'), Carbon::parse('2026-10-22'), $admin);
    $period = app(PayoutService::class)->generate(Carbon::parse('2026-10-23 00:05:00'));

    return ['period' => $period->refresh(), 'suppliers' => $suppliers, 'admin' => $admin];
}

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

it('prefixes formula-like text with an apostrophe in CSV but keeps negative numbers numeric', function () {
    Carbon::setTestNow('2026-10-23 14:05:00');
    $placement = placementWithStock(4000, rakUmum(), 5);
    $placement->product->update(['name' => '=1+2']);
    sell(kasir(), [[$placement->refresh(), 1]]);

    $csv = $this->actingAs(admin())->get(route('reports.download', ['LAP-01', 'from' => '2026-10-23', 'to' => '2026-10-23', 'format' => 'csv']))->streamedContent();

    expect($csv)->toContain(";'=1+2;")
        ->and(ReportService::csvValue('+62812', 'text'))->toBe("'+62812")
        ->and(ReportService::csvValue('-x', 'text'))->toBe("'-x")
        ->and(ReportService::csvValue('@SUM(A1)', 'text'))->toBe("'@SUM(A1)")
        ->and(ReportService::csvValue(-30000, 'money'))->toBe('-30000');
});

it('shows the final selling price in LAP-01 without a reference number column', function () {
    Carbon::setTestNow('2026-10-23 14:05:00');
    $placement = placementWithStock(4000, kulkas(), 5);
    sell(kasir(), [[$placement, 2]]);

    $report = app(ReportService::class)->build('LAP-01', ['from' => '2026-10-23', 'to' => '2026-10-23'], admin());
    $labels = array_values(array_map(fn (array $c) => $c[0], $report['columns']));

    expect($labels)->toContain('Harga jual akhir')
        ->and(implode('|', $labels))->not->toContain('referensi')
        ->and($report['rows'][0]['price'])->toBe(4500)
        ->and($report['rows'][0]['subtotal'])->toBe(9000);
});

it('allows the cashier only their own LAP-01 without cost columns', function () {
    $placement = placementWithStock(4321, stock: 5);
    $mine = kasir();
    $other = kasir();
    $own = sell($mine, [[$placement, 1]]);
    $theirs = sell($other, [[$placement, 1]]);

    $csv = $this->actingAs($mine)->get(route('reports.download', ['LAP-01', 'format' => 'csv', 'cashier' => $other->id]))->streamedContent();
    $header = strtok(substr($csv, 3), "\r\n");
    expect($csv)->toContain($own->number)->not->toContain($theirs->number)
        ->toContain(';4321;')
        ->not->toContain(';648;')
        ->not->toContain(';3673;')
        ->and($header)->not->toContain('Komisi')
        ->and($header)->not->toContain('Hak supplier')
        ->and($header)->not->toContain('Harga jual dasar');

    $this->actingAs($mine)->get(route('reports.index'))->assertOk()
        ->assertDontSee('LAP-02')
        ->assertDontSee('omisi');

    foreach (['LAP-02', 'LAP-03', 'LAP-04', 'LAP-08', 'LAP-09'] as $code) {
        $this->actingAs($mine)->get(route('reports.download', [$code, 'format' => 'csv']))->assertForbidden();
    }
});

it('builds LAP-02 from base price, commission and a separate cold fee using the PRD 5.4 example', function () {
    Storage::fake('local');
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = reportExamplePeriod();
    $service = app(PayoutService::class);
    $service->submit($period, $admin);
    $service->decide($period->refresh(), dosen(), true, null);
    $payoutA = $period->supplierPayouts()->where('supplier_id', $s['A']->id)->firstOrFail();
    $this->actingAs($admin)->post(route('payouts.transfer', $payoutA), [
        'status' => 'paid', 'paid_at' => now()->toDateTimeString(), 'transfer_fee' => '2.500', 'proof' => UploadedFile::fake()->image('bukti.png'),
    ])->assertRedirect();

    $report = app(ReportService::class)->build('LAP-02', ['from' => '2026-10-16', 'to' => '2026-10-23'], $admin);
    $labels = array_values(array_map(fn (array $c) => $c[0], $report['columns']));
    $row = fn (string $product): array => collect($report['rows'])->firstWhere('product', $product);

    expect($labels)->toBe(['Produk', 'Supplier', 'Qty', 'Harga jual dasar', 'Komisi/unit', 'Total komisi', 'Biaya dingin', 'Margin'])
        ->and(collect($row('Risoles'))->only(['supplier', 'qty', 'base_price', 'commission_unit', 'commission_total', 'cold_total', 'margin'])->all())
        ->toBe(['supplier' => 'Supplier A', 'qty' => 100, 'base_price' => 7000, 'commission_unit' => 1050, 'commission_total' => 105000, 'cold_total' => 0, 'margin' => 105000])
        ->and(collect($row('Es Teh Botol'))->only(['qty', 'base_price', 'commission_unit', 'commission_total', 'cold_total', 'margin'])->all())
        ->toBe(['qty' => 80, 'base_price' => 4000, 'commission_unit' => 600, 'commission_total' => 48000, 'cold_total' => 25000, 'margin' => 73000])
        ->and(collect($row('Brownies'))->only(['commission_unit', 'commission_total'])->all())->toBe(['commission_unit' => 1500, 'commission_total' => 75000])
        ->and($row('MDR QRIS')['margin'])->toBe(0)
        ->and($row('Kerugian TANPA_DANA')['margin'])->toBe(0)
        ->and($row('Biaya transfer')['margin'])->toBe(-2500)
        ->and($report['totals']['commission_total'])->toBe(228000)
        ->and($report['totals']['cold_total'])->toBe(25000)
        ->and($report['totals']['margin'])->toBe(250500);

    $csv = $this->actingAs($admin)->get(route('reports.download', ['LAP-02', 'from' => '2026-10-16', 'to' => '2026-10-23', 'format' => 'csv']))->streamedContent();
    expect($csv)->toContain('Produk;Supplier;Qty;Harga jual dasar;Komisi/unit;Total komisi;Biaya dingin;Margin')
        ->toContain('Risoles;Supplier A;100;7000;1050;105000;0;105000')
        ->toContain('Biaya transfer;')
        ->not->toContain('arkup')
        ->not->toContain('efund');
});

it('deducts MDR and approved TANPA_DANA claims from the LAP-02 net margin', function () {
    Carbon::setTestNow('2026-10-19 10:00:00');
    $admin = admin();
    app(Settings::class)->update(['mdr_bp' => 70], $admin);
    $placement = placementWithStock(5000, rakUmum(), 10);
    sell(kasir(), [[$placement, 2]]);
    $unfunded = sell(kasir(), [[$placement, 1]]);
    $recon = app(ReconciliationService::class);
    $recon->markNoMutation($unfunded->payments->first(), $admin, 'Tidak ada di mutasi');
    $recon->decideUnfunded($recon->proposeUnfunded($unfunded, 5000, 'Bukti bayar palsu', $admin), dosen(), true, null);

    $report = app(ReportService::class)->build('LAP-02', ['from' => '2026-10-19', 'to' => '2026-10-19'], $admin);
    $row = fn (string $product): array => collect($report['rows'])->firstWhere('product', $product);

    // Komisi 3 × 750 = 2.250; MDR 0,7% dari 10.000 dan 5.000 = 70 + 35; TANPA_DANA 5.000.
    expect($report['totals']['commission_total'])->toBe(2250)
        ->and($row('MDR QRIS')['margin'])->toBe(-105)
        ->and($row('Kerugian TANPA_DANA')['margin'])->toBe(-5000)
        ->and($report['totals']['margin'])->toBe(2250 - 105 - 5000)
        ->and($report['sections'][0]['items']['Margin bersih'])->toBe(rupiah(2250 - 105 - 5000));
});

it('lists recipients with bank or e-wallet in LAP-03 without carried balances and checks the invariant', function () {
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = reportExamplePeriod();

    $report = app(ReportService::class)->build('LAP-03', ['period' => $period->id], $admin);
    $labels = array_values(array_map(fn (array $c) => $c[0], $report['columns']));
    $amount = fn (string $name): int => collect($report['rows'])->firstWhere('name', $name)['amount'];
    $invariant = collect($report['sections'])->firstWhere('title', 'Cek invarian')['items'];

    expect($labels)->toContain('Rekening / e-wallet')
        ->and(implode('|', $labels))->not->toContain('erbawa')
        ->and(implode('|', array_keys($report['columns'])))->not->toContain('carried')
        ->and($amount('Supplier A'))->toBe(595000)
        ->and($amount('Supplier B'))->toBe(272000)
        ->and($amount('Supplier C'))->toBe(425000)
        ->and(collect($report['rows'])->firstWhere('type', 'Pengelola')['amount'])->toBe(253000)
        ->and(collect($report['rows'])->firstWhere('name', 'Supplier A')['bank'])->toContain($s['A']->bankAccount->account_number)
        ->and($invariant['QRIS masuk (bersih)'])->toBe(rupiah(1545000))
        ->and($invariant['Diterima supplier + pengelola'])->toBe(rupiah(1545000))
        ->and($invariant['Status'])->toBe('Seimbang')
        ->and($report['totals']['amount'])->toBe(1292000)
        ->and($report['draft'])->toBeTrue();

    $csv = $this->actingAs($admin)->get(route('reports.download', ['LAP-03', 'period' => $period->id, 'format' => 'csv']))->streamedContent();
    expect($csv)->toContain('Rekening / e-wallet')->not->toContain('erbawa');
});

it('shows base sales, commission deduction, net, adjustments and received amount in LAP-04', function () {
    ['period' => $period, 'suppliers' => $s, 'admin' => $admin] = reportExamplePeriod();
    app(PayoutService::class)->addAdjustment($period, $s['B'], -2000, 'Kemasan rusak', $admin);

    $slip = app(ReportService::class)->build('LAP-04', ['period' => $period->id, 'supplier' => $s['B']->id], $admin);
    $labels = array_values(array_map(fn (array $c) => $c[0], $slip['columns']));
    $pick = fn (array $row): array => collect($row)->only(['product', 'showcase', 'qty', 'base_price', 'base_total', 'commission', 'amount'])->all();

    expect($labels)->toBe(['Produk / rincian', 'Showcase / keterangan', 'Qty terjual', 'Harga jual dasar', 'Total penjualan dasar', 'Potongan komisi', 'Hak bersih'])
        ->and($pick($slip['rows'][0]))->toBe(['product' => 'Es Teh Botol', 'showcase' => 'Kulkas (dingin)', 'qty' => 50, 'base_price' => 4000, 'base_total' => 200000, 'commission' => -30000, 'amount' => 170000])
        ->and($pick($slip['rows'][1]))->toBe(['product' => 'Es Teh Botol', 'showcase' => 'Rak Umum', 'qty' => 30, 'base_price' => 4000, 'base_total' => 120000, 'commission' => -18000, 'amount' => 102000])
        ->and($slip['rows'][2]['product'])->toBe('Penyesuaian')
        ->and($slip['rows'][2]['showcase'])->toBe('Kemasan rusak')
        ->and($slip['rows'][2]['amount'])->toBe(-2000)
        ->and($slip['totals']['base_total'])->toBe(320000)
        ->and($slip['totals']['commission'])->toBe(-48000)
        ->and($slip['totals']['amount'])->toBe(270000)
        ->and($slip['sections'][0]['items'])->toBe([
            'Total penjualan dasar' => rupiah(320000),
            'Potongan komisi' => rupiah(-48000),
            'Hak bersih supplier' => rupiah(272000),
            'Penyesuaian' => rupiah(-2000),
            'Diterima' => rupiah(270000),
        ]);

    $csv = $this->actingAs($admin)->get(route('reports.download', ['LAP-04', 'period' => $period->id, 'supplier' => $s['B']->id, 'format' => 'csv']))->streamedContent();
    expect($csv)->toContain('Es Teh Botol;Kulkas (dingin);50;4000;200000;-30000;170000')
        ->not->toContain('erbawa');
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
        ->and($slip['rows'][0]['base_price'])->toBe(5000)
        ->and($slip['rows'][0]['amount'])->toBe(8500)
        ->and($reports->filename($slip, 'pdf'))->toBe('LAP-04_slip-supplier_'.$placement->product->supplier->code.'_20261023.pdf');

    $this->actingAs($admin)->get(route('reports.download', ['LAP-03', 'period' => $period->id, 'format' => 'pdf']))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($admin)->get(route('reports.download', ['LAP-04', 'period' => $period->id, 'supplier' => $placement->product->supplier_id, 'format' => 'pdf']))
        ->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('shows the merchant reference of the matched mutation and counts needs_review in LAP-08', function () {
    Carbon::setTestNow('2026-10-19 10:00:00');
    $admin = admin();
    $placement = placementWithStock(5000, rakUmum(), 10);
    $matched = sell(kasir(), [[$placement, 1]]);
    $review = sell(kasir(), [[$placement, 2]]);
    $mutation = bankMutation(5000, $matched->payments->first()->confirmed_at, $admin);
    $mutation->update(['merchant_ref' => 'GP-7788']);
    app(ReconciliationService::class)->matchManually($matched->payments->first(), $mutation, $admin);
    $review->payments->first()->update(['recon_status' => 'needs_review']);

    $report = app(ReportService::class)->build('LAP-08', ['from' => '2026-10-19', 'to' => '2026-10-19'], $admin);
    $row = collect($report['rows'])->firstWhere('number', $matched->number);

    expect($row['reference'])->toBe('GP-7788')
        ->and($row['status'])->toBe('Cocok')
        ->and($row['difference'])->toBe(0)
        ->and($report['meta']['Cocok / perlu tinjauan / tanpa mutasi / belum dicek'])->toBe('1 / 1 / 0 / 0');
});

it('labels dotted audit actions in the LAP-09 filter instead of showing the raw key', function () {
    $admin = admin();
    app(AuditLogger::class)->log('supplier.created', null, null, null, $admin);

    $this->actingAs($admin)->get(route('reports.index'))->assertOk()
        ->assertSee('Supplier ditambah')
        ->assertDontSee('>supplier.created<', false);
});

it('renders every report as PDF for admin', function (string $code) {
    $placement = placementWithStock(stock: 5);
    sell(kasir(), [[$placement, 1]]);

    $this->actingAs(admin())->get(route('reports.download', [$code, 'format' => 'pdf']))->assertOk()->assertHeader('content-type', 'application/pdf');
})->with(['LAP-01', 'LAP-02', 'LAP-08']);

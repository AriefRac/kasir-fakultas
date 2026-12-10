<?php

/*
| Impor CSV GoPay Merchant (FR-REK-02, design §8.1, §12 no. 3, TD-1).
|
| tests/Fixtures/gopay-sample.csv adalah fixture SINTETIS, bukan format ekspor GoPay asli
| (menunggu contoh dari pengguna, design §14 Q1). Nama kolom tidak di-hardcode: importer membaca
| pemetaan kolom per unggahan, jadi saat format asli diketahui cukup ubah pemetaannya.
*/

use App\Enums\MutationStatus;
use App\Models\AuditLog;
use App\Models\BankMutation;
use App\Models\ReconImport;
use App\Models\User;
use App\Services\ReconciliationService;
use App\Services\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake('local');
});

/**
 * Pemetaan untuk fixture sintetis.
 *
 * @return array{occurred_at: string, amount: string, status: string, success_value: string, merchant_ref: string, mdr_fee: string, datetime_format: string}
 */
function gopayMapping(): array
{
    return [
        'occurred_at' => 'Waktu Transaksi',
        'amount' => 'Nominal',
        'status' => 'Status',
        'success_value' => 'Berhasil',
        'merchant_ref' => 'ID Transaksi',
        'mdr_fee' => 'Biaya MDR',
        'datetime_format' => 'd/m/Y H:i:s',
    ];
}

function gopayFile(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('mutasi-gopay.csv', (string) file_get_contents(base_path('tests/Fixtures/gopay-sample.csv')));
}

/**
 * @param  array<string, string>|null  $mapping
 */
function importCsv(User $user, ?UploadedFile $file = null, ?array $mapping = null): TestResponse
{
    return test()->actingAs($user)->post(route('recon.import'), [
        'file' => $file ?? gopayFile(),
        'mapping' => $mapping ?? gopayMapping(),
    ], ['Accept' => 'text/html']);
}

it('maps columns, reads WIB time, gross amount and the success status', function () {
    $admin = admin();
    $response = importCsv($admin);

    $import = ReconImport::query()->sole();
    $response->assertRedirect(route('recon.imports.show', $import));

    expect($import->rows_total)->toBe(9)
        ->and($import->rows_new)->toBe(6)
        ->and($import->rows_duplicate)->toBe(0)
        ->and($import->rows_skipped)->toBe(3)
        ->and($import->imported_by)->toBe($admin->id)
        ->and($import->mapping)->toBe(gopayMapping())
        ->and(Storage::disk('local')->exists($import->file_path))->toBeTrue();

    $first = BankMutation::query()->where('merchant_ref', 'GP-0001')->sole();
    expect($first->occurred_at->format('Y-m-d H:i:s'))->toBe('2026-12-09 10:15:30')
        ->and($first->occurred_at->timezoneName)->toBe('Asia/Jakarta')
        ->and($first->date->toDateString())->toBe('2026-12-09')
        ->and($first->amount)->toBe(15000)
        ->and($first->mdr_fee)->toBe(105)
        ->and($first->status)->toBe(MutationStatus::Unidentified)
        ->and($first->source)->toBe('csv')
        ->and($first->recon_import_id)->toBe($import->id)
        ->and($first->payment_id)->toBeNull()
        ->and($first->created_by)->toBe($admin->id)
        ->and($first->row_hash)->toHaveLength(64)
        ->and($first->raw_data['ID Transaksi'])->toBe('GP-0001');

    expect(BankMutation::query()->where('merchant_ref', 'GP-0002')->sole()->amount)->toBe(7500);

    $nearMidnight = BankMutation::query()->where('amount', 5000)->sole();
    $afterMidnight = BankMutation::query()->where('amount', 12000)->sole();
    expect($nearMidnight->date->toDateString())->toBe('2026-12-09')
        ->and($afterMidnight->date->toDateString())->toBe('2026-12-10');

    expect(AuditLog::query()->where('action', 'recon.imported')->where('auditable_id', (string) $import->id)->exists())->toBeTrue();
});

it('counts rows with a failed status as skipped and does not store them', function () {
    importCsv(admin());

    $import = ReconImport::query()->sole();
    expect(BankMutation::query()->where('merchant_ref', 'GP-0003')->exists())->toBeFalse()
        ->and(collect($import->skip_reasons)->firstWhere('line', 4)['reason'])->toContain('Berhasil');
});

it('keeps importing when some rows are broken and lists them in the summary', function () {
    importCsv(admin());

    $import = ReconImport::query()->sole();
    $lines = collect($import->skip_reasons)->pluck('line')->all();

    expect(BankMutation::query()->count())->toBe(6)
        ->and(BankMutation::query()->whereIn('merchant_ref', ['GP-0007', 'GP-0008'])->exists())->toBeFalse()
        ->and($lines)->toBe([4, 8, 9]);

    $this->actingAs(admin())->get(route('recon.imports.show', $import))
        ->assertOk()
        ->assertSee('Baris 8')
        ->assertSee('Baris 9');
});

it('is idempotent: uploading the same file again only counts duplicates', function () {
    $admin = admin();
    importCsv($admin);
    importCsv($admin);

    $second = ReconImport::query()->latest('id')->first();
    expect(ReconImport::query()->count())->toBe(2)
        ->and($second->rows_new)->toBe(0)
        ->and($second->rows_duplicate)->toBe(6)
        ->and($second->rows_skipped)->toBe(3)
        ->and(BankMutation::query()->count())->toBe(6);
});

it('still stores mutations on a closed day but warns that they are not processed', function () {
    $admin = admin();
    $service = app(ReconciliationService::class);
    $service->setMerchantTotal($service->day('2026-12-10'), 0, $admin);
    $service->close($service->day('2026-12-10'), $admin);

    importCsv($admin);

    expect(BankMutation::query()->whereDate('date', '2026-12-10')->count())->toBe(2);
    $this->actingAs($admin)->get(route('recon.imports.show', ReconImport::query()->sole()))
        ->assertOk()
        ->assertSee('Hari sudah ditutup')
        ->assertSee(wib_date('2026-12-10'));
});

it('fills date_from and date_to for a multi-day export', function () {
    importCsv(admin());

    $import = ReconImport::query()->sole();
    expect($import->date_from->toDateString())->toBe('2026-12-09')
        ->and($import->date_to->toDateString())->toBe('2026-12-11');
});

it('stores cells starting with = + - @ as plain text', function () {
    importCsv(admin());

    $formula = BankMutation::query()->where('amount', 5000)->sole();
    $plus = BankMutation::query()->where('amount', 12000)->sole();
    $minus = BankMutation::query()->where('amount', 8000)->sole();

    expect($formula->merchant_ref)->toBe('=HYPERLINK("http://contoh.test")')
        ->and($formula->raw_data['Catatan'])->toBe('=1+1')
        ->and($plus->merchant_ref)->toBe('+6281234')
        ->and($plus->raw_data['Catatan'])->toBe('@SUM(A1)')
        ->and($minus->merchant_ref)->toBe('-GP-0006')
        ->and($minus->raw_data['Catatan'])->toBe('-2+3');
});

it('prefixes imported formula-like text with a quote when exported in the LAP-08 CSV', function () {
    $admin = admin();
    importCsv($admin);

    $csv = $this->actingAs($admin)->get(route('reports.download', ['LAP-08', 'from' => '2026-12-09', 'to' => '2026-12-11', 'format' => 'csv']))->streamedContent();

    expect($csv)->toContain("'=HYPERLINK")
        ->and($csv)->toContain("'+6281234")
        ->and($csv)->toContain("'-GP-0006")
        ->and($csv)->toContain('GP-0001');
});

it('remembers the last mapping in csv_column_mapping and prefills the form with it', function () {
    $csv = "Tanggal;Jumlah;Keadaan\n2026-12-09 10:00;10000;SUKSES\n";
    $mapping = [
        'occurred_at' => 'Tanggal',
        'amount' => 'Jumlah',
        'status' => 'Keadaan',
        'success_value' => 'sukses',
        'merchant_ref' => '',
        'mdr_fee' => '',
        'datetime_format' => 'Y-m-d H:i',
    ];
    $admin = admin();

    importCsv($admin, UploadedFile::fake()->createWithContent('lain.csv', $csv), $mapping)->assertRedirect();

    $stored = app(Settings::class)->get('csv_column_mapping');
    expect($stored)->toBe($mapping)
        ->and(BankMutation::query()->sole()->amount)->toBe(10000)
        ->and(BankMutation::query()->sole()->merchant_ref)->toBeNull();

    $this->actingAs($admin)->get(route('recon.index'))->assertOk()->assertSee('value="Keadaan"', false);
});

it('rejects a non-CSV or oversized file with 422', function () {
    $admin = admin();

    $this->actingAs($admin)->postJson(route('recon.import'), ['file' => UploadedFile::fake()->image('mutasi.png'), 'mapping' => gopayMapping()])
        ->assertUnprocessable()->assertJsonValidationErrors('file');
    $this->actingAs($admin)->postJson(route('recon.import'), ['file' => UploadedFile::fake()->create('mutasi.csv', 3000, 'text/csv'), 'mapping' => gopayMapping()])
        ->assertUnprocessable()->assertJsonValidationErrors('file');

    expect(ReconImport::query()->count())->toBe(0)->and(BankMutation::query()->count())->toBe(0);
});

it('rejects a mapping that points to a column missing from the file', function () {
    $mapping = array_merge(gopayMapping(), ['amount' => 'Jumlah Bruto']);

    $this->actingAs(admin())->postJson(route('recon.import'), ['file' => gopayFile(), 'mapping' => $mapping])
        ->assertUnprocessable()->assertJsonValidationErrors('mapping.amount');

    expect(ReconImport::query()->count())->toBe(0);
});

it('lets only admin import; dosen may view the import summary, kasir may not', function () {
    importCsv(kasir())->assertForbidden();
    importCsv(dosen())->assertForbidden();
    expect(ReconImport::query()->count())->toBe(0);

    importCsv(admin());
    $import = ReconImport::query()->sole();

    $this->actingAs(dosen())->get(route('recon.imports.show', $import))->assertOk();
    $this->actingAs(kasir())->get(route('recon.imports.show', $import))->assertForbidden();
});

it('stores a manual mutation with source manual and merchant_ref', function () {
    $this->actingAs(admin())->post(route('recon.unidentified', today()->toDateString()), [
        'amount' => '5.000', 'merchant_ref' => 'GP-MANUAL', 'note' => 'Input manual',
    ])->assertRedirect();

    $mutation = BankMutation::query()->sole();
    expect($mutation->source)->toBe('manual')
        ->and($mutation->merchant_ref)->toBe('GP-MANUAL')
        ->and($mutation->row_hash)->toBeNull()
        ->and($mutation->recon_import_id)->toBeNull();
});

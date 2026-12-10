<?php

/*
| Daftar aksi audit v2.0 (FR-AUD-01, task 15): aksi kritis tercatat di audit_logs dengan nama
| yang terdaftar di config/audit.php, dan setiap nama aksi yang dipakai kode punya label.
*/

use App\Enums\RequestStatus;
use App\Models\AuditLog;
use App\Models\SettingChangeRequest;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Catatan audit terakhir untuk sebuah aksi, sekaligus memastikan aksinya terdaftar dengan label.
 */
function latestRegisteredAudit(string $action): AuditLog
{
    $labels = config('audit.actions');
    expect($labels)->toHaveKey($action)
        ->and($labels[$action])->toBeString()->not->toBe('');

    $log = AuditLog::query()->where('action', $action)->latest('id')->first();
    expect($log)->not->toBeNull("Aksi {$action} tidak tercatat di audit_logs.")
        ->and($log->actionLabel())->toBe($labels[$action]);

    return $log;
}

/**
 * Nama aksi literal yang dipakai kode di app/ lewat ->log(...) atau ->logChanges(...), beserta
 * jumlah panggilan yang argumen aksinya tidak memuat literal sama sekali (tidak bisa dicek).
 *
 * @return array{actions: list<string>, dynamic: list<string>}
 */
function auditActionsUsedInApp(): array
{
    $actions = [];
    $dynamic = [];
    foreach (File::allFiles(app_path()) as $file) {
        if ($file->getExtension() !== 'php' || $file->getFilename() === 'AuditLogger.php') {
            continue;
        }
        preg_match_all('/->(?:log|logChanges)\(\s*([^,]+?),/s', $file->getContents(), $calls);
        foreach ($calls[1] as $argument) {
            preg_match_all("/'([^']+)'/", $argument, $literals);
            if ($literals[1] === []) {
                $dynamic[] = $file->getFilename().': '.trim($argument);
            }
            array_push($actions, ...$literals[1]);
        }
    }

    return ['actions' => array_values(array_unique($actions)), 'dynamic' => $dynamic];
}

it('logs a CSV mutation import as recon.imported', function () {
    Storage::fake('local');
    $admin = admin();

    $this->actingAs($admin)->post(route('recon.import'), [
        'file' => UploadedFile::fake()->createWithContent('mutasi-gopay.csv', (string) file_get_contents(base_path('tests/Fixtures/gopay-sample.csv'))),
        'mapping' => [
            'occurred_at' => 'Waktu Transaksi',
            'amount' => 'Nominal',
            'status' => 'Status',
            'success_value' => 'Berhasil',
            'merchant_ref' => 'ID Transaksi',
            'mdr_fee' => 'Biaya MDR',
            'datetime_format' => 'd/m/Y H:i:s',
        ],
    ])->assertRedirect();

    $log = latestRegisteredAudit('recon.imported');
    expect($log->user_id)->toBe($admin->id);
});

it('logs a manual reconciliation match as recon.payment_matched', function () {
    $admin = admin();
    $payment = sell(kasir(), [[placementWithStock(4000, stock: 5), 1]])->payments->first();
    $mutation = bankMutation($payment->amount, $payment->confirmed_at, $admin);

    $this->actingAs($admin)->post(route('recon.payment', $payment), ['action' => 'match', 'mutation_id' => $mutation->id])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $log = latestRegisteredAudit('recon.payment_matched');
    expect($log->user_id)->toBe($admin->id)
        ->and($log->after)->toMatchArray(['mutation_id' => $mutation->id, 'mutation_amount' => 4000, 'automatic' => false]);
});

it('logs an overpayment returned to the buyer as overpayment.returned', function () {
    Storage::fake('local');
    $admin = admin();
    $overpayment = sell(kasir(), [[placementWithStock(18500, stock: 5), 1]], [['amount' => 20000]])->overpayment;

    $this->actingAs($admin)->post(route('overpayments.return', $overpayment), ['proof' => UploadedFile::fake()->image('bukti.jpg')])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $log = latestRegisteredAudit('overpayment.returned');
    expect($log->user_id)->toBe($admin->id)
        ->and($log->after)->toMatchArray(['status' => 'returned', 'excess_amount' => 1500]);
});

it('logs a commission request and both kinds of dosen decision', function () {
    $admin = admin();
    $dosen = dosen();

    $this->actingAs($admin)->post(route('settings.commission'), ['commission_percent' => 20, 'reason' => 'Biaya operasional naik'])->assertSessionHasNoErrors();
    expect(latestRegisteredAudit('setting.commission_requested')->user_id)->toBe($admin->id);

    $this->actingAs($dosen)->post(route('approvals.commission', SettingChangeRequest::query()->latest('id')->firstOrFail()), ['decision' => 'reject', 'note' => 'Belum perlu'])->assertSessionHasNoErrors();
    expect(SettingChangeRequest::query()->latest('id')->firstOrFail()->status)->toBe(RequestStatus::Rejected)
        ->and(latestRegisteredAudit('setting.commission_rejected')->user_id)->toBe($dosen->id);

    $this->actingAs($admin)->post(route('settings.commission'), ['commission_percent' => 20, 'reason' => 'Diajukan lagi'])->assertSessionHasNoErrors();
    $this->actingAs($dosen)->post(route('approvals.commission', SettingChangeRequest::query()->latest('id')->firstOrFail()), ['decision' => 'approve'])->assertSessionHasNoErrors();
    expect(SettingChangeRequest::query()->latest('id')->firstOrFail()->status)->toBe(RequestStatus::Approved)
        ->and(latestRegisteredAudit('setting.commission_approved')->user_id)->toBe($dosen->id);
});

it('registers every audit action used in app/ with a label', function () {
    ['actions' => $actions, 'dynamic' => $dynamic] = auditActionsUsedInApp();

    expect(count($actions))->toBeGreaterThan(40)
        ->and($dynamic)->toBe([])
        ->and(array_values(array_diff($actions, array_keys(config('audit.actions')))))->toBe([]);
});

it('keeps no audit action or label from the v1.9 refund, markup, carry-over, or reference model', function () {
    $stale = collect(config('audit.actions'))
        ->filter(fn (string $label, string $action) => preg_match('/refund|markup|carr|reference|referensi|terbawa/i', $action.' '.$label) === 1);

    expect($stale->all())->toBe([]);
});

it('shows audit changes as readable fields instead of raw json', function () {
    $admin = admin();
    app(AuditLogger::class)->log('overpayment.returned', null, ['status' => 'open'], ['status' => 'returned', 'excess_amount' => 72000], $admin);

    $this->actingAs($admin)->get(route('audit.index'))->assertOk()
        ->assertSee('Kelebihan bayar')
        ->assertSee('Rp72.000')
        ->assertDontSee('{&quot;status&quot;', false)
        ->assertDontSee('{"status"', false);
});

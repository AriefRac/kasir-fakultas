<?php

use App\Enums\RequestStatus;
use App\Models\AuditLog;
use App\Models\SettingChangeRequest;
use App\Services\Settings;

it('has the documented defaults', function () {
    $settings = app(Settings::class);

    expect($settings->int('reference_digits'))->toBe(6)
        ->and($settings->int('reference_unique_days'))->toBe(90)
        ->and($settings->int('payout_cutoff_day'))->toBe(5)
        ->and($settings->get('payout_cutoff_time'))->toBe('00:00')
        ->and($settings->commissionBp())->toBe(1500);
});

it('saves ordinary settings immediately with an audit log', function () {
    $this->actingAs(admin())->put(route('settings.update'), [
        'default_cold_fee' => 700, 'reference_digits' => 6, 'reference_unique_days' => 90, 'payout_cutoff_day' => 5,
        'payout_cutoff_time' => '00:00', 'report_unit_name' => 'Inkubasi FST', 'csv_separator' => ',', 'mdr_percent' => 0,
    ])->assertRedirect();

    app(Settings::class)->flush();
    $changedKeys = AuditLog::query()->where('action', 'setting.updated')->get()->pluck('after.key')->all();
    expect(app(Settings::class)->int('default_cold_fee'))->toBe(700)
        ->and($changedKeys)->toContain('default_cold_fee', 'csv_separator')
        ->and($changedKeys)->not->toContain('reference_digits');
});

it('applies a commission change only after dosen approval', function () {
    $placement = placementWithStock(4000, stock: 0);
    $admin = admin();

    $this->actingAs($admin)->post(route('settings.commission'), ['commission_percent' => 20, 'reason' => 'Biaya operasional naik'])->assertRedirect();
    $request = SettingChangeRequest::query()->firstOrFail();
    expect($request->key)->toBe('commission_bp')
        ->and($request->new_value)->toBe(2000)
        ->and($request->status)->toBe(RequestStatus::Requested)
        ->and($placement->fresh()->pricing()['commission_unit'])->toBe(600)
        ->and(AuditLog::query()->where('action', 'setting.commission_requested')->exists())->toBeTrue();

    $this->actingAs($admin)->post(route('approvals.commission', $request), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs(kasir())->post(route('approvals.commission', $request), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs(dosen())->post(route('approvals.commission', $request), ['decision' => 'approve'])->assertRedirect();

    app(Settings::class)->flush();
    expect($request->refresh()->status)->toBe(RequestStatus::Approved)
        ->and($request->effective_at)->not->toBeNull()
        ->and(app(Settings::class)->commissionBp())->toBe(2000)
        ->and($placement->fresh()->pricing()['commission_unit'])->toBe(800)
        ->and($placement->fresh()->pricing()['supplier_net_unit'])->toBe(3200)
        ->and($placement->fresh()->sellingPrice())->toBe(4000)
        ->and(AuditLog::query()->where('action', 'setting.commission_approved')->exists())->toBeTrue();
});

it('rejects a commission request while another is pending or when the value is unchanged', function () {
    $admin = admin();

    $this->actingAs($admin)->post(route('settings.commission'), ['commission_percent' => 15, 'reason' => 'Sama'])->assertSessionHasErrors('commission');
    $this->actingAs($admin)->post(route('settings.commission'), ['commission_percent' => 12.5, 'reason' => 'Turun'])->assertSessionHasNoErrors();
    $this->actingAs($admin)->post(route('settings.commission'), ['commission_percent' => 18, 'reason' => 'Lagi'])->assertSessionHasErrors('commission');
    $this->actingAs(dosen())->post(route('settings.commission'), ['commission_percent' => 18, 'reason' => 'Dosen'])->assertForbidden();

    expect(SettingChangeRequest::query()->count())->toBe(1)
        ->and(SettingChangeRequest::query()->value('new_value'))->toBe(1250);
});

it('keeps the commission when dosen rejects the request', function () {
    $request = app(Settings::class)->requestCommissionChange(2000, admin(), 'Naik');

    $this->actingAs(dosen())->post(route('approvals.commission', $request), ['decision' => 'reject', 'note' => 'Belum perlu'])->assertRedirect();

    app(Settings::class)->flush();
    expect($request->refresh()->status)->toBe(RequestStatus::Rejected)
        ->and(app(Settings::class)->commissionBp())->toBe(1500);
});

it('no longer serves the old markup URIs', function () {
    $request = app(Settings::class)->requestCommissionChange(2000, admin(), 'Naik');

    $this->actingAs(admin())->post('/pengaturan/markup', ['markup_percent' => 20])->assertNotFound();
    $this->actingAs(dosen())->post("/persetujuan/markup/{$request->id}", ['decision' => 'approve'])->assertNotFound();
    $this->actingAs(dosen())->get(route('approvals.index', ['tab' => 'commission']))->assertOk()->assertSee('Komisi')->assertSee('20%');
});

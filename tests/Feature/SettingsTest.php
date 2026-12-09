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

it('applies a markup change only after dosen approval', function () {
    $placement = placementWithStock(4000, stock: 0);
    $admin = admin();

    $this->actingAs($admin)->post(route('settings.markup'), ['markup_percent' => 20, 'reason' => 'Biaya naik'])->assertRedirect();
    $request = SettingChangeRequest::query()->firstOrFail();
    expect($request->status)->toBe(RequestStatus::Requested)
        ->and($placement->fresh()->pricing()['commission_unit'])->toBe(600);

    $this->actingAs($admin)->post(route('approvals.markup', $request), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs(dosen())->post(route('approvals.markup', $request), ['decision' => 'approve'])->assertRedirect();

    app(Settings::class)->flush();
    expect($request->refresh()->effective_at)->not->toBeNull()
        ->and($placement->fresh()->pricing()['commission_unit'])->toBe(800)
        ->and($placement->fresh()->sellingPrice())->toBe(4000);
});

<?php

namespace App\Http\Controllers;

use App\Models\SettingChangeRequest;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengaturan sistem (SCR-23, FR-SET-01..06). Komisi diajukan Admin, disetujui Dosen.
 */
class SettingController extends Controller
{
    public function __construct(private Settings $settings) {}

    public function edit(): View
    {
        Gate::authorize('view-settings');

        return view('settings.edit', [
            's' => $this->settings->all(),
            'requests' => SettingChangeRequest::query()->with(['requester', 'decider'])->latest()->limit(10)->get(),
            'canEdit' => Gate::allows('manage-settings'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $data = $request->validate([
            'default_cold_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'merchant_nmid' => ['nullable', 'string', 'max:50'],
            'merchant_name' => ['nullable', 'string', 'max:255'],
            'reference_digits' => ['required', 'integer', 'min:4', 'max:20'],
            'reference_unique_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'payout_cutoff_day' => ['required', 'integer', 'between:0,6'],
            'payout_cutoff_time' => ['required', 'date_format:H:i'],
            'report_unit_name' => ['required', 'string', 'max:255'],
            'report_address' => ['nullable', 'string', 'max:500'],
            'report_signer_name' => ['nullable', 'string', 'max:255'],
            'csv_separator' => ['required', Rule::in([';', ','])],
            'mdr_percent' => ['required', 'numeric', 'min:0', 'max:10'],
            'logo' => ['nullable', 'image', 'max:1024'],
        ], [], [
            'default_cold_fee' => 'biaya showcase default', 'reference_digits' => 'jumlah digit no. referensi',
            'reference_unique_days' => 'masa unik no. referensi', 'report_unit_name' => 'nama unit', 'mdr_percent' => 'MDR',
        ]);

        $values = [
            'default_cold_fee' => (int) $data['default_cold_fee'],
            'merchant_nmid' => (string) ($data['merchant_nmid'] ?? ''),
            'merchant_name' => (string) ($data['merchant_name'] ?? ''),
            'reference_digits' => (int) $data['reference_digits'],
            'reference_unique_days' => (int) $data['reference_unique_days'],
            'payout_cutoff_day' => (int) $data['payout_cutoff_day'],
            'payout_cutoff_time' => $data['payout_cutoff_time'],
            'report_unit_name' => $data['report_unit_name'],
            'report_address' => (string) ($data['report_address'] ?? ''),
            'report_signer_name' => (string) ($data['report_signer_name'] ?? ''),
            'csv_separator' => $data['csv_separator'],
            'mdr_bp' => (int) round(((float) $data['mdr_percent']) * 100),
            'allow_negative_stock' => $request->boolean('allow_negative_stock'),
        ];
        if ($request->hasFile('logo')) {
            $values['report_logo_path'] = $request->file('logo')->store('logo', 'local');
        }

        $this->settings->update($values, $request->user());

        return back()->with('status', 'Pengaturan disimpan.');
    }

    public function requestCommission(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');
        $data = $request->validate([
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['commission_percent' => 'komisi', 'reason' => 'alasan']);

        $this->settings->requestCommissionChange((int) round(((float) $data['commission_percent']) * 100), $request->user(), $data['reason']);

        return back()->with('status', 'Perubahan komisi diajukan ke Dosen Pengawas. Komisi lama tetap berlaku sampai disetujui.');
    }
}

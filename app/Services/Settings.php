<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\Setting;
use App\Models\SettingChangeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan sistem (FR-SET-01..06). Komisi hanya berubah lewat persetujuan Dosen.
 */
class Settings
{
    /**
     * Nilai bawaan (PRD 6.11, PLAN M3). `csv_column_mapping` = pemetaan kolom impor CSV terakhir (design TD-1).
     *
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'commission_bp' => 1500,
        'default_cold_fee' => 500,
        'merchant_nmid' => '',
        'merchant_name' => '',
        'payout_cutoff_day' => 5,
        'payout_cutoff_time' => '00:00',
        'report_unit_name' => 'Inkubasi FST',
        'report_address' => 'Fakultas Sains dan Teknologi',
        'report_signer_name' => '',
        'report_logo_path' => null,
        'csv_separator' => ';',
        'mdr_bp' => 0,
        'allow_negative_stock' => false,
        'recon_time_tolerance_minutes' => 10,
        'csv_column_mapping' => null,
    ];

    /** Kunci yang butuh persetujuan Dosen. */
    public const APPROVAL_KEYS = ['commission_bp'];

    /** @var array<string, mixed>|null */
    private ?array $cache = null;

    public function __construct(private AuditLogger $audit) {}

    public function get(string $key): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->cache === null) {
            $stored = Setting::query()->pluck('value', 'key')->all();
            $this->cache = array_merge(self::DEFAULTS, $stored);
        }

        return $this->cache;
    }

    public function commissionBp(): int
    {
        return (int) $this->get('commission_bp');
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    public function bool(string $key): bool
    {
        return (bool) $this->get($key);
    }

    /**
     * Simpan pengaturan biasa langsung + audit log (FR-SET, PLAN M3).
     *
     * @param  array<string, mixed>  $values
     */
    public function update(array $values, User $user): void
    {
        DB::transaction(function () use ($values, $user): void {
            foreach ($values as $key => $value) {
                if (in_array($key, self::APPROVAL_KEYS, true) || ! array_key_exists($key, self::DEFAULTS)) {
                    continue;
                }
                $old = $this->get($key);
                if ($old === $value) {
                    continue;
                }
                $this->put($key, $value, $user);
                $this->audit->log('setting.updated', null, ['key' => $key, 'value' => $old], ['key' => $key, 'value' => $value], $user);
            }
        });
    }

    public function requestCommissionChange(int $newBasisPoints, User $user, ?string $reason): SettingChangeRequest
    {
        if (SettingChangeRequest::query()->where('key', 'commission_bp')->where('status', RequestStatus::Requested)->exists()) {
            throw ValidationException::withMessages(['commission' => 'Masih ada pengajuan komisi yang menunggu keputusan Dosen.']);
        }
        if ($newBasisPoints === $this->commissionBp()) {
            throw ValidationException::withMessages(['commission' => 'Komisi baru sama dengan komisi yang berlaku.']);
        }

        $request = SettingChangeRequest::query()->create([
            'key' => 'commission_bp',
            'old_value' => $this->commissionBp(),
            'new_value' => $newBasisPoints,
            'reason' => $reason,
            'requested_by' => $user->id,
            'status' => RequestStatus::Requested,
        ]);
        $this->audit->log('setting.commission_requested', $request, ['commission_bp' => $this->commissionBp()], ['commission_bp' => $newBasisPoints, 'reason' => $reason], $user);

        return $request;
    }

    /**
     * Dosen memutuskan; komisi berlaku sejak waktu persetujuan, untuk penjualan setelahnya.
     */
    public function decideChange(SettingChangeRequest $request, User $dosen, bool $approve, ?string $note): void
    {
        if ($request->status !== RequestStatus::Requested) {
            throw ValidationException::withMessages(['request' => 'Pengajuan ini sudah diputuskan.']);
        }

        DB::transaction(function () use ($request, $dosen, $approve, $note): void {
            $request->fill([
                'status' => $approve ? RequestStatus::Approved : RequestStatus::Rejected,
                'decided_by' => $dosen->id,
                'decided_at' => now(),
                'decision_note' => $note,
                'effective_at' => $approve ? now() : null,
            ])->save();

            if ($approve) {
                $this->put($request->key, $request->new_value, $dosen);
            }
            $this->audit->log(
                $approve ? 'setting.commission_approved' : 'setting.commission_rejected',
                $request,
                ['commission_bp' => $request->old_value],
                ['commission_bp' => $request->new_value, 'note' => $note],
                $dosen,
            );
        });
    }

    private function put(string $key, mixed $value, User $user): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $user->id]);
        $this->cache = null;
    }

    public function flush(): void
    {
        $this->cache = null;
    }
}

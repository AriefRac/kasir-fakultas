<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Akun (FR-AUTH-03, 04; PLAN D5, D6).
 */
class AccountService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): User
    {
        $isDosen = ($data['account_type'] ?? 'operational') === AccountType::Operational->value && ($data['role'] ?? null) === Role::Dosen->value;

        $user = User::query()->create([
            ...$data,
            'status' => $isDosen ? UserStatus::PendingApproval : UserStatus::Active,
            'must_change_password' => true,
            'created_by' => $admin->id,
        ]);
        $this->audit->log('user.created', $user, null, $this->snapshot($user), $admin);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data, User $admin): void
    {
        $user->fill($data);
        $this->audit->logChanges('user.updated', $user);
        $user->save();
    }

    public function setActive(User $user, bool $active, User $admin): void
    {
        if ($user->id === $admin->id) {
            throw ValidationException::withMessages(['user' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
        }
        if ($user->isDosen() && $user->status === UserStatus::Active && ! $active) {
            abort(403, 'Dosen Pengawas aktif hanya bisa diganti lewat serah terima akun Dosen baru.');
        }
        if ($user->status === UserStatus::PendingApproval) {
            throw ValidationException::withMessages(['user' => 'Akun ini masih menunggu persetujuan Dosen Pengawas.']);
        }
        if ($active && $user->isDosen()) {
            abort(403, 'Akun Dosen hanya aktif setelah disetujui Dosen Pengawas yang aktif.');
        }
        if ($active && $user->isKasir() && $user->isExpired()) {
            throw ValidationException::withMessages(['user' => 'Perpanjang masa aktif kasir dulu sebelum mengaktifkan.']);
        }

        $before = $user->status;
        $user->status = $active ? UserStatus::Active : UserStatus::Inactive;
        $user->save();
        $this->audit->log($active ? 'user.activated' : 'user.deactivated', $user, ['status' => $before], ['status' => $user->status], $admin);
    }

    /**
     * Reset oleh Admin (termasuk Dosen, PLAN D5); pengguna wajib ganti saat login.
     *
     * @return string password sementara (ditampilkan sekali ke Admin)
     */
    public function resetPassword(User $user, User $admin): string
    {
        $temporary = Str::password(10, symbols: false);
        $user->forceFill([
            'password' => $temporary,
            'must_change_password' => true,
            'password_reset_by' => $admin->id,
        ])->save();
        $this->audit->log('user.password_reset', $user, null, ['username' => $user->username, 'role' => $user->role], $admin);

        return $temporary;
    }

    /**
     * Serah terima Dosen: Dosen aktif menyetujui akun baru, lalu dirinya otomatis nonaktif (PLAN D6).
     */
    public function decideDosen(User $candidate, User $dosen, bool $approve, ?string $note): void
    {
        if (! $candidate->isDosen() || $candidate->status !== UserStatus::PendingApproval) {
            throw ValidationException::withMessages(['candidate' => 'Akun ini tidak sedang menunggu persetujuan.']);
        }

        DB::transaction(function () use ($candidate, $dosen, $approve, $note): void {
            if ($approve) {
                $candidate->forceFill([
                    'status' => UserStatus::Active,
                    'approved_by' => $dosen->id,
                    'approved_at' => now(),
                ])->save();

                User::query()
                    ->where('role', Role::Dosen)
                    ->where('status', UserStatus::Active)
                    ->where('id', '!=', $candidate->id)
                    ->update(['status' => UserStatus::Inactive]);
            } else {
                $candidate->forceFill(['status' => UserStatus::Inactive])->save();
            }

            $this->audit->log($approve ? 'user.dosen_approved' : 'user.dosen_rejected', $candidate, ['status' => 'pending_approval'], [
                'status' => $candidate->status,
                'previous_dosen' => $dosen->username,
                'note' => $note,
            ], $dosen);
        });
    }

    /**
     * Job harian: nonaktifkan kasir yang masa aktifnya lewat (FR-AUTH-03).
     */
    public function deactivateExpired(): int
    {
        $expired = User::query()
            ->where('role', Role::Kasir)
            ->where('status', UserStatus::Active)
            ->whereNotNull('active_until')
            ->whereDate('active_until', '<', today())
            ->get();

        foreach ($expired as $user) {
            $user->status = UserStatus::Inactive;
            $user->save();
            $this->audit->log('user.expired', $user, ['status' => 'active'], ['status' => 'inactive', 'active_until' => $user->active_until?->toDateString()], null);
        }

        return $expired->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        return $user->only(['name', 'username', 'email', 'account_type', 'role', 'identity_number', 'active_until', 'status']);
    }
}

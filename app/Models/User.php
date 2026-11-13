<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property ?string $email
 * @property AccountType $account_type
 * @property ?Role $role
 * @property ?string $identity_number
 * @property ?Carbon $active_until
 * @property UserStatus $status
 * @property bool $must_change_password
 * @property ?Carbon $last_login_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'pin', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'pin' => 'hashed',
            'account_type' => AccountType::class,
            'role' => Role::class,
            'status' => UserStatus::class,
            'active_until' => 'date',
            'must_change_password' => 'boolean',
            'approved_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->account_type === AccountType::Operational && $this->role === Role::Admin;
    }

    public function isDosen(): bool
    {
        return $this->account_type === AccountType::Operational && $this->role === Role::Dosen;
    }

    public function isKasir(): bool
    {
        return $this->account_type === AccountType::Operational && $this->role === Role::Kasir;
    }

    public function isPortal(): bool
    {
        return $this->account_type === AccountType::Portal;
    }

    public function hasRole(Role ...$roles): bool
    {
        return $this->account_type === AccountType::Operational && in_array($this->role, $roles, true);
    }

    /**
     * Akun boleh dipakai: status aktif dan, untuk kasir, masa aktif belum lewat (FR-AUTH-03).
     */
    public function canSignIn(): bool
    {
        if ($this->status !== UserStatus::Active) {
            return false;
        }

        return ! ($this->isKasir() && $this->isExpired());
    }

    public function isExpired(): bool
    {
        return $this->active_until !== null && $this->active_until->lt(today());
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = array_map(fn (string $p): string => mb_substr($p, 0, 1), array_slice($parts, 0, 2));

        return mb_strtoupper(implode('', $letters));
    }

    /**
     * Cek "dirinya sendiri": nomor identitas akun sama dengan supplier (PLAN §5).
     */
    public function isSameIdentityAs(?string $identityNumber): bool
    {
        return $this->identity_number !== null && $this->identity_number !== ''
            && $identityNumber !== null && trim($identityNumber) === trim($this->identity_number);
    }

    public function roleLabel(): string
    {
        return $this->isPortal() ? 'Akun portal' : ($this->role?->label() ?? '-');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'cashier_id');
    }
}

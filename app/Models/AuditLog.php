<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Audit log hanya bisa ditambah (FR-AUD-01, PLAN M0).
 *
 * @property int $id
 * @property ?int $user_id
 * @property string $action
 * @property ?string $auditable_type
 * @property ?string $auditable_id
 * @property ?array<string, mixed> $before
 * @property ?array<string, mixed> $after
 * @property ?string $ip
 * @property Carbon $created_at
 * @property-read ?User $user
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Audit log tidak bisa diubah.');
        });

        static::deleting(function (): void {
            throw new LogicException('Audit log tidak bisa dihapus.');
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Label aksi untuk layar. Nama aksi memuat titik (mis. recon.imported), jadi label diambil
     * dari array config, bukan lewat notasi titik config() yang akan memecah nama aksinya.
     */
    public function actionLabel(): string
    {
        /** @var array<string, string> $labels */
        $labels = config('audit.actions', []);

        return $labels[$this->action] ?? $this->action;
    }
}

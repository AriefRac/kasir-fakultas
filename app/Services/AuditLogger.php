<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Pencatat audit log: siapa, kapan, aksi, sebelum/sesudah, IP (FR-AUD-01).
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(string $action, ?Model $subject = null, ?array $before = null, ?array $after = null, ?User $user = null): AuditLog
    {
        $user ??= Auth::user();

        return AuditLog::query()->create([
            'user_id' => $user?->getKey(),
            'action' => $action,
            'auditable_type' => $subject ? $subject::class : null,
            'auditable_id' => $subject?->getKey() !== null ? (string) $subject->getKey() : null,
            'before' => $before === null ? null : $this->normalize($before),
            'after' => $after === null ? null : $this->normalize($after),
            'ip' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }

    /**
     * Catat perubahan model: hanya kolom yang berubah (dipanggil sebelum save()).
     *
     * @param  list<string>|null  $only
     */
    public function logChanges(string $action, Model $model, ?array $only = null): ?AuditLog
    {
        $dirty = $model->getDirty();
        if ($only !== null) {
            $dirty = array_intersect_key($dirty, array_flip($only));
        }
        unset($dirty['updated_at'], $dirty['password'], $dirty['pin'], $dirty['remember_token']);
        if ($dirty === []) {
            return null;
        }
        $before = [];
        foreach (array_keys($dirty) as $key) {
            $before[$key] = $model->getOriginal($key);
        }
        $after = [];
        foreach (array_keys($dirty) as $key) {
            $after[$key] = $model->getAttribute($key);
        }

        return $this->log($action, $model, $before, $after);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        array_walk_recursive($data, function (mixed &$value): void {
            if ($value instanceof BackedEnum) {
                $value = $value->value;
            } elseif ($value instanceof \DateTimeInterface) {
                $value = $value->format('Y-m-d H:i:s');
            }
        });

        return $data;
    }
}

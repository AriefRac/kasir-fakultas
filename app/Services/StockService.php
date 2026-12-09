<?php

namespace App\Services;

use App\Enums\MovementStatus;
use App\Enums\OpnameStatus;
use App\Enums\PlacementStatus;
use App\Enums\Role;
use App\Enums\StockMovementType;
use App\Models\Placement;
use App\Models\Showcase;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Codes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua perubahan stok lewat kelas ini, sehingga placements.stock selalu sama dengan
 * Σ stock_movements.qty yang verified (PLAN M4).
 */
class StockService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function apply(
        Placement $placement,
        StockMovementType $type,
        int $qty,
        User $user,
        array $attributes = [],
        MovementStatus $status = MovementStatus::Verified,
        ?Model $reference = null,
    ): StockMovement {
        return DB::transaction(function () use ($placement, $type, $qty, $user, $attributes, $status, $reference): StockMovement {
            $locked = Placement::query()->lockForUpdate()->findOrFail($placement->id);

            $movement = new StockMovement(array_merge([
                'placement_id' => $locked->id,
                'type' => $type,
                'qty' => $qty,
                'user_id' => $user->id,
                'status' => $status,
                'occurred_at' => now(),
            ], $attributes));
            if ($status === MovementStatus::Verified) {
                $movement->verified_by ??= $user->id;
                $movement->verified_at ??= now();
            }
            if ($reference !== null) {
                $movement->reference()->associate($reference);
            }
            $movement->save();

            if ($status === MovementStatus::Verified && $qty !== 0) {
                $locked->increment('stock', $qty);
                $placement->stock = $locked->stock;
            }

            return $movement;
        });
    }

    /**
     * Barang masuk + tanda terima titip (FR-STK-01).
     *
     * @param  list<array<string, mixed>>  $lines  [{placement_id, qty, expiry_date?}]
     */
    public function receive(Supplier $supplier, array $lines, User $user, ?string $note = null): StockReceipt
    {
        $lines = array_values(array_filter($lines, fn (array $line): bool => (int) ($line['qty'] ?? 0) > 0));
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => 'Isi minimal satu barang dengan qty lebih dari 0.']);
        }

        return DB::transaction(function () use ($supplier, $lines, $user, $note): StockReceipt {
            $receipt = StockReceipt::query()->create([
                'code' => Codes::daily('stock_receipts', 'TT'),
                'supplier_id' => $supplier->id,
                'received_by' => $user->id,
                'received_at' => now(),
                'note' => $note,
            ]);

            foreach ($lines as $line) {
                $placement = Placement::query()->with('product')->findOrFail($line['placement_id']);
                if ($placement->product->supplier_id !== $supplier->id || $placement->status !== PlacementStatus::Active) {
                    throw ValidationException::withMessages(['lines' => 'Penempatan tidak aktif atau bukan milik supplier ini.']);
                }
                $this->apply($placement, StockMovementType::In, (int) $line['qty'], $user, [
                    'expiry_date' => $line['expiry_date'] ?? null,
                ], reference: $receipt);
            }

            $this->audit->log('stock.received', $receipt, null, [
                'supplier' => $supplier->code,
                'lines' => $lines,
            ], $user);

            return $receipt;
        });
    }

    /**
     * Pindah stok antar-penempatan produk yang sama (FR-STK-04).
     */
    public function transfer(Placement $from, Placement $to, int $qty, User $user, ?string $note = null): void
    {
        if ($from->product_id !== $to->product_id) {
            throw ValidationException::withMessages(['to_placement_id' => 'Stok hanya bisa dipindah antar-showcase untuk produk yang sama.']);
        }
        if ($from->id === $to->id) {
            throw ValidationException::withMessages(['to_placement_id' => 'Showcase asal dan tujuan tidak boleh sama.']);
        }
        if ($to->status !== PlacementStatus::Active) {
            throw ValidationException::withMessages(['to_placement_id' => 'Penempatan tujuan tidak aktif.']);
        }
        if ($qty < 1) {
            throw ValidationException::withMessages(['qty' => 'Qty minimal 1.']);
        }

        DB::transaction(function () use ($from, $to, $qty, $user, $note): void {
            $out = $this->apply($from, StockMovementType::TransferOut, -$qty, $user, ['note' => $note]);
            $this->apply($to, StockMovementType::TransferIn, $qty, $user, ['note' => $note], reference: $out);
            $this->audit->log('stock.transferred', $from, null, [
                'from_placement' => $from->id,
                'to_placement' => $to->id,
                'qty' => $qty,
                'note' => $note,
            ], $user);
        });
    }

    public function returnToSupplier(Placement $placement, int $qty, User $user, string $note): StockMovement
    {
        if ($qty < 1) {
            throw ValidationException::withMessages(['qty' => 'Qty minimal 1.']);
        }
        $movement = $this->apply($placement, StockMovementType::ReturnToSupplier, -$qty, $user, ['note' => $note]);
        $this->audit->log('stock.returned', $movement, null, ['placement' => $placement->id, 'qty' => $qty, 'note' => $note], $user);

        return $movement;
    }

    /**
     * Rusak/kedaluwarsa. Input Kasir menunggu verifikasi Admin; input Admin langsung
     * terverifikasi (FR-STK-03, PLAN D14). Kerugian ditanggung supplier (PLAN D1).
     */
    public function recordLoss(Placement $placement, StockMovementType $type, int $qty, User $user, string $note, ?string $expiryDate = null): StockMovement
    {
        if (! in_array($type, [StockMovementType::Damaged, StockMovementType::Expired], true)) {
            throw ValidationException::withMessages(['type' => 'Jenis harus rusak atau kedaluwarsa.']);
        }
        if ($qty < 1) {
            throw ValidationException::withMessages(['qty' => 'Qty minimal 1.']);
        }
        $status = $user->isAdmin() ? MovementStatus::Verified : MovementStatus::Pending;
        $movement = $this->apply($placement, $type, -$qty, $user, ['note' => $note, 'expiry_date' => $expiryDate], $status);
        $this->audit->log('stock.loss_recorded', $movement, null, [
            'placement' => $placement->id,
            'type' => $type->value,
            'qty' => $qty,
            'status' => $status->value,
            'note' => $note,
        ], $user);

        return $movement;
    }

    public function verifyLoss(StockMovement $movement, User $admin, bool $approve, ?string $note = null): void
    {
        if ($movement->status !== MovementStatus::Pending) {
            throw ValidationException::withMessages(['movement' => 'Catatan ini sudah diverifikasi.']);
        }

        DB::transaction(function () use ($movement, $admin, $approve, $note): void {
            $placement = Placement::query()->lockForUpdate()->findOrFail($movement->placement_id);
            $movement->fill([
                'status' => $approve ? MovementStatus::Verified : MovementStatus::Rejected,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'decision_note' => $note,
            ])->save();
            if ($approve) {
                $placement->increment('stock', $movement->qty);
            }
            $this->audit->log($approve ? 'stock.loss_verified' : 'stock.loss_rejected', $movement, ['status' => 'pending'], [
                'status' => $movement->status->value,
                'note' => $note,
            ], $admin);
        });
    }

    /**
     * Input opname per showcase (FR-STK-06).
     *
     * @param  array<int|string, int|string|null>  $counts  placement_id => hitungan fisik
     */
    public function submitOpname(Showcase $showcase, array $counts, User $user, ?string $note = null): StockOpname
    {
        $placements = $showcase->activePlacements()->with('product')->get();
        if ($placements->isEmpty()) {
            throw ValidationException::withMessages(['counts' => 'Showcase ini belum punya penempatan aktif.']);
        }

        return DB::transaction(function () use ($showcase, $placements, $counts, $user, $note): StockOpname {
            $opname = StockOpname::query()->create([
                'code' => Codes::daily('stock_opnames', 'OPN'),
                'showcase_id' => $showcase->id,
                'counted_by' => $user->id,
                'counter_role' => $user->role,
                'status' => OpnameStatus::Submitted,
                'note' => $note,
            ]);

            foreach ($placements as $placement) {
                $raw = $counts[$placement->id] ?? null;
                if ($raw === null || $raw === '') {
                    throw ValidationException::withMessages(["counts.{$placement->id}" => 'Isi hitungan fisik untuk '.$placement->product->name.'.']);
                }
                $counted = (int) $raw;
                if ($counted < 0) {
                    throw ValidationException::withMessages(["counts.{$placement->id}" => 'Hitungan fisik tidak boleh negatif.']);
                }
                $opname->lines()->create([
                    'placement_id' => $placement->id,
                    'system_qty' => $placement->stock,
                    'counted_qty' => $counted,
                    'difference' => $counted - $placement->stock,
                    // Sementara: hak supplier per unit, dasar nilai ganti rugi menunggu Q2 (task 13).
                    'purchase_price_snapshot' => $placement->pricing()['supplier_net_unit'],
                ]);
            }

            $this->audit->log('opname.submitted', $opname, null, ['showcase' => $showcase->code, 'counts' => $counts], $user);

            return $opname;
        });
    }

    /**
     * Opname Kasir disetujui Admin; opname Admin disetujui Dosen; penyetuju ≠ penginput.
     * Selisih diterapkan sebagai mutasi opname_adjust, jadi penjualan setelah hitung tetap terhitung.
     */
    public function decideOpname(StockOpname $opname, User $approver, bool $approve, ?string $note = null): void
    {
        if ($opname->status !== OpnameStatus::Submitted) {
            throw ValidationException::withMessages(['opname' => 'Opname ini sudah diputuskan.']);
        }

        DB::transaction(function () use ($opname, $approver, $approve, $note): void {
            $opname->fill([
                'status' => $approve ? OpnameStatus::Approved : OpnameStatus::Rejected,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'decision_note' => $note,
            ])->save();

            if ($approve) {
                foreach ($opname->lines()->with('placement')->get() as $line) {
                    if ($line->difference !== 0) {
                        $this->apply($line->placement, StockMovementType::OpnameAdjust, $line->difference, $approver, [
                            'note' => 'Opname '.$opname->code,
                        ], reference: $opname);
                    }
                }
            }

            $this->audit->log($approve ? 'opname.approved' : 'opname.rejected', $opname, ['status' => 'submitted'], [
                'status' => $opname->status->value,
                'note' => $note,
            ], $approver);
        });
    }

    public function canDecideOpname(User $user, StockOpname $opname): bool
    {
        if ($opname->counted_by === $user->id) {
            return false;
        }

        return $opname->approverRole() === Role::Dosen ? $user->isDosen() : $user->isAdmin();
    }
}

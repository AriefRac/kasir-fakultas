<?php

namespace App\Services;

use App\Enums\RefundStatus;
use App\Enums\StockMovementType;
use App\Enums\TransactionStatus;
use App\Models\Refund;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use App\Support\Codes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Refund penuh/sebagian per item, disetujui Dosen (FR-RFD-01..05, PLAN D18).
 */
class RefundService
{
    public function __construct(private StockService $stock, private AuditLogger $audit) {}

    /**
     * @param  array<int|string, array{qty?:int|string|null, restock?:bool|string|null}>  $lines  transaction_item_id => data
     */
    public function request(Transaction $transaction, User $user, array $lines, string $reason): Refund
    {
        if ($transaction->status === TransactionStatus::Unfunded) {
            throw ValidationException::withMessages(['items' => 'Transaksi TANPA_DANA tidak bisa direfund.']);
        }

        $items = $transaction->items()->get()->keyBy('id');
        $pending = $this->pendingQuantities($transaction);
        $selected = [];

        foreach ($lines as $itemId => $line) {
            $qty = (int) ($line['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            /** @var TransactionItem|null $item */
            $item = $items->get((int) $itemId);
            if ($item === null) {
                throw ValidationException::withMessages(['items' => 'Item tidak ditemukan di transaksi ini.']);
            }
            $available = $item->refundableQty() - ($pending[$item->id] ?? 0);
            if ($qty > $available) {
                throw ValidationException::withMessages([
                    "items.{$item->id}.qty" => "Qty refund {$item->product_name} melebihi qty yang tersisa ({$available}).",
                ]);
            }
            $selected[] = [$item, $qty, filter_var($line['restock'] ?? false, FILTER_VALIDATE_BOOLEAN)];
        }

        if ($selected === []) {
            throw ValidationException::withMessages(['items' => 'Pilih minimal satu item dengan qty refund.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan refund wajib diisi.']);
        }

        return DB::transaction(function () use ($transaction, $user, $selected, $reason): Refund {
            $total = 0;
            foreach ($selected as [$item, $qty]) {
                $total += $item->selling_price * $qty;
            }

            $refund = Refund::query()->create([
                'code' => Codes::daily('refunds', 'RFD'),
                'transaction_id' => $transaction->id,
                'total' => $total,
                'reason' => $reason,
                'requested_by' => $user->id,
                'status' => RefundStatus::Requested,
            ]);

            foreach ($selected as [$item, $qty, $restock]) {
                $refund->items()->create([
                    'transaction_item_id' => $item->id,
                    'qty' => $qty,
                    'amount' => $item->selling_price * $qty,
                    'restock' => $restock,
                ]);
            }

            $this->audit->log('refund.requested', $refund, null, [
                'transaction' => $transaction->number,
                'total' => $total,
                'reason' => $reason,
            ], $user);

            return $refund;
        });
    }

    /**
     * Hanya Dosen. Disetujui: qty_refunded bertambah, status transaksi berubah, stok kembali
     * untuk item bercentang "kembalikan ke stok".
     */
    public function decide(Refund $refund, User $dosen, bool $approve, ?string $note): void
    {
        if ($refund->status !== RefundStatus::Requested) {
            throw ValidationException::withMessages(['refund' => 'Refund ini sudah diputuskan.']);
        }

        DB::transaction(function () use ($refund, $dosen, $approve, $note): void {
            if ($approve) {
                foreach ($refund->items()->get() as $line) {
                    $item = TransactionItem::query()->lockForUpdate()->findOrFail($line->transaction_item_id);
                    if ($line->qty > $item->refundableQty()) {
                        throw ValidationException::withMessages(['refund' => "Qty refund {$item->product_name} melebihi qty yang tersisa."]);
                    }
                    $item->increment('qty_refunded', $line->qty);
                    if ($line->restock) {
                        $this->stock->apply($item->placement, StockMovementType::RefundRestock, $line->qty, $dosen, [
                            'note' => 'Refund '.$refund->code,
                        ], reference: $refund);
                    }
                }

                $transaction = $refund->transaction()->with('items')->firstOrFail();
                $remaining = $transaction->items->sum(fn (TransactionItem $i): int => $i->refundableQty());
                $transaction->status = $remaining === 0 ? TransactionStatus::Refunded : TransactionStatus::PartiallyRefunded;
                $transaction->save();
            }

            $refund->fill([
                'status' => $approve ? RefundStatus::Approved : RefundStatus::Rejected,
                'decided_by' => $dosen->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ])->save();

            $this->audit->log($approve ? 'refund.approved' : 'refund.rejected', $refund, ['status' => 'requested'], [
                'status' => $refund->status->value,
                'total' => $refund->total,
                'note' => $note,
            ], $dosen);
        });
    }

    public function markPaid(Refund $refund, User $admin, string $proofPath): void
    {
        if ($refund->status !== RefundStatus::Approved) {
            throw ValidationException::withMessages(['refund' => 'Hanya refund yang sudah disetujui yang bisa dicatat transfernya.']);
        }
        $refund->fill([
            'status' => RefundStatus::Paid,
            'paid_by' => $admin->id,
            'paid_at' => now(),
            'proof_path' => $proofPath,
        ])->save();
        $this->audit->log('refund.paid', $refund, ['status' => 'approved'], ['status' => 'paid', 'proof' => $proofPath], $admin);
    }

    /**
     * Qty yang masih dalam pengajuan (belum diputuskan) per item.
     *
     * @return array<int, int>
     */
    public function pendingQuantities(Transaction $transaction): array
    {
        $pending = [];
        $refunds = $transaction->refunds()->where('status', RefundStatus::Requested)->with('items')->get();
        foreach ($refunds as $refund) {
            foreach ($refund->items as $line) {
                $pending[$line->transaction_item_id] = ($pending[$line->transaction_item_id] ?? 0) + $line->qty;
            }
        }

        return $pending;
    }
}

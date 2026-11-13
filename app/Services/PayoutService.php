<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\OpnameStatus;
use App\Enums\PayoutLineSource;
use App\Enums\PayoutPeriodStatus;
use App\Enums\PayoutStatus;
use App\Enums\RecipientType;
use App\Enums\ReconDayStatus;
use App\Enums\ReconStatus;
use App\Enums\RefundStatus;
use App\Enums\RequestStatus;
use App\Enums\TransactionStatus;
use App\Models\BankAccountCorrection;
use App\Models\Payout;
use App\Models\PayoutAdjustment;
use App\Models\PayoutPeriod;
use App\Models\ReconciliationDay;
use App\Models\Refund;
use App\Models\StockOpnameLine;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\UnfundedClaim;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pencairan Jumat (FR-PCR-01..07, 12, 13; PLAN D1, D12).
 *
 * Invarian (PLAN §4): Σ QRIS masuk (tanpa kelebihan bayar & dana belum teridentifikasi, setelah MDR)
 * − Σ refund = Σ dibayar ke supplier + pendapatan pengelola + Σ perubahan saldo terbawa.
 */
class PayoutService
{
    public function __construct(private Settings $settings, private AuditLogger $audit) {}

    /**
     * Titik cutoff terakhir yang ≤ $now (default Jumat 00.00 WIB).
     */
    public function latestCutoff(?Carbon $now = null): Carbon
    {
        $now = ($now ?? now())->copy();
        $day = $this->settings->int('payout_cutoff_day');
        [$hour, $minute] = array_map('intval', explode(':', (string) $this->settings->get('payout_cutoff_time')) + [0, 0]);

        $candidate = $now->copy()->setTime($hour, $minute);
        while ($candidate->dayOfWeek !== $day || $candidate->gt($now)) {
            $candidate->subDay()->setTime($hour, $minute);
        }

        return $candidate;
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: Carbon} [mulai, selesai, tanggal bayar]
     */
    public function boundsForCutoff(Carbon $cutoff): array
    {
        return [$cutoff->copy()->subDays(7), $cutoff->copy()->subSecond(), $cutoff->copy()->startOfDay()];
    }

    /**
     * Buat draf PCR-YYYYMMDD untuk periode yang baru berakhir. Aman dijalankan ulang (FR-PCR-02).
     */
    public function generate(?Carbon $now = null, ?User $user = null, bool $recalculateExisting = true): PayoutPeriod
    {
        [$startsAt, $endsAt, $payDate] = $this->boundsForCutoff($this->latestCutoff($now));
        $code = 'PCR-'.$payDate->format('Ymd');

        $period = PayoutPeriod::query()->firstOrCreate(['code' => $code], [
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'pay_date' => $payDate->toDateString(),
            'status' => PayoutPeriodStatus::Draft,
        ]);

        if ($period->wasRecentlyCreated) {
            $this->audit->log('payout.generated', $period, null, ['code' => $code], $user);
        }
        if ($period->isDraft() && ($period->wasRecentlyCreated || $recalculateExisting)) {
            $this->recalculate($period, $user, false);
        }

        return $period;
    }

    /**
     * Hitung ulang draf. Penyesuaian manual dipertahankan (FR-PCR-03).
     */
    public function recalculate(PayoutPeriod $period, ?User $user = null, bool $log = true): void
    {
        if (! $period->isDraft()) {
            throw ValidationException::withMessages(['period' => 'Hanya draf yang bisa dihitung ulang.']);
        }

        DB::transaction(function () use ($period): void {
            Transaction::query()->where('payout_period_id', $period->id)->update(['payout_period_id' => null]);
            Refund::query()->where('payout_period_id', $period->id)->update(['payout_period_id' => null]);
            UnfundedClaim::query()->where('payout_period_id', $period->id)->update(['payout_period_id' => null]);
            StockOpnameLine::query()->where('payout_period_id', $period->id)->update(['payout_period_id' => null]);
            $period->payouts()->delete();

            $candidates = Transaction::query()
                ->with(['payments.mutation', 'unfundedClaims', 'items', 'overpayment'])
                ->whereNull('payout_period_id')
                ->where('paid_at', '<=', $period->ends_at)
                ->orderBy('paid_at')
                ->get();
            $included = $candidates->filter(fn (Transaction $t): bool => $t->isSettled())->values();
            Transaction::query()->whereIn('id', $included->pluck('id'))->update(['payout_period_id' => $period->id]);

            $refunds = Refund::query()
                ->with('items.transactionItem')
                ->whereIn('status', [RefundStatus::Approved, RefundStatus::Paid])
                ->whereNull('payout_period_id')
                ->whereHas('transaction', fn ($q) => $q->whereNotNull('payout_period_id'))
                ->get();
            Refund::query()->whereIn('id', $refunds->pluck('id'))->update(['payout_period_id' => $period->id]);

            $claims = UnfundedClaim::query()
                ->with('transaction')
                ->where('status', ClaimStatus::Approved)
                ->whereNull('payout_period_id')
                ->whereHas('transaction', fn ($q) => $q->whereNotNull('payout_period_id'))
                ->get();
            UnfundedClaim::query()->whereIn('id', $claims->pluck('id'))->update(['payout_period_id' => $period->id]);

            $losses = StockOpnameLine::query()
                ->with(['placement.product', 'opname'])
                ->where('difference', '<', 0)
                ->whereNull('payout_period_id')
                ->whereHas('opname', fn ($q) => $q->where('status', OpnameStatus::Approved))
                ->get();
            StockOpnameLine::query()->whereIn('id', $losses->pluck('id'))->update(['payout_period_id' => $period->id]);

            $mdrBp = $this->settings->int('mdr_bp');
            /** @var array<int, array{gross:int, deductions:int, adjustments:int, lines:list<array<string, mixed>>}> $suppliers */
            $suppliers = [];
            $manager = ['gross' => 0, 'deductions' => 0, 'adjustments' => 0, 'lines' => []];
            $totals = ['markup' => 0, 'cold' => 0, 'markup_refunded' => 0, 'cold_refunded' => 0, 'mdr' => 0, 'unfunded' => 0, 'stock_loss' => 0, 'adjustments' => 0, 'qris_in' => 0, 'refunds_out' => 0, 'sales' => 0];

            $add = function (array &$bucket, string $field, int $amount, PayoutLineSource $source, ?Model $reference, string $description, int $sign = 1): void {
                if ($amount === 0) {
                    return;
                }
                $bucket[$field] += $amount;
                $bucket['lines'][] = [
                    'source' => $source,
                    'reference_type' => $reference ? $reference::class : null,
                    'reference_id' => $reference?->getKey(),
                    'amount' => $sign * $amount,
                    'description' => $description,
                ];
            };
            $supplierBucket = function (int $supplierId) use (&$suppliers): void {
                $suppliers[$supplierId] ??= ['gross' => 0, 'deductions' => 0, 'adjustments' => 0, 'lines' => []];
            };

            foreach ($included as $transaction) {
                $totals['sales'] += $transaction->total;
                foreach ($transaction->items as $item) {
                    $supplierBucket($item->supplier_id);
                    $label = $transaction->number.' · '.$item->receiptLabel().' × '.$item->qty;
                    $add($suppliers[$item->supplier_id], 'gross', $item->purchase_price * $item->qty, PayoutLineSource::PurchasePrice, $item, $label);
                    $markup = $item->markup_unit * $item->qty;
                    $cold = $item->cold_fee * $item->qty;
                    $totals['markup'] += $markup;
                    $totals['cold'] += $cold;
                    $add($manager, 'gross', $markup, PayoutLineSource::Markup, $item, $label);
                    $add($manager, 'gross', $cold, PayoutLineSource::ColdFee, $item, $label);
                }

                $mdr = Money::percentOf($transaction->total, $mdrBp);
                $totals['mdr'] += $mdr;
                $add($manager, 'deductions', $mdr, PayoutLineSource::Mdr, $transaction, 'MDR '.$transaction->number, -1);

                $received = $transaction->payments
                    ->filter(fn ($p) => $p->recon_status === ReconStatus::Matched && $p->mutation !== null)
                    ->sum(fn ($p) => $p->mutation->amount);
                $totals['qris_in'] += (int) $received - (int) ($transaction->overpayment->amount ?? 0) - $mdr;
            }

            foreach ($refunds as $refund) {
                $totals['refunds_out'] += $refund->total;
                foreach ($refund->items as $line) {
                    $item = $line->transactionItem;
                    $supplierBucket($item->supplier_id);
                    $label = $refund->code.' · '.$item->receiptLabel().' × '.$line->qty;
                    $add($suppliers[$item->supplier_id], 'deductions', $item->purchase_price * $line->qty, PayoutLineSource::Refund, $refund, $label, -1);
                    $markup = $item->markup_unit * $line->qty;
                    $cold = $item->cold_fee * $line->qty;
                    $totals['markup_refunded'] += $markup;
                    $totals['cold_refunded'] += $cold;
                    $add($manager, 'deductions', $markup + $cold, PayoutLineSource::Refund, $refund, $label, -1);
                }
            }

            foreach ($claims as $claim) {
                $totals['unfunded'] += $claim->amount;
                $add($manager, 'deductions', $claim->amount, PayoutLineSource::Unfunded, $claim, 'TANPA_DANA '.$claim->transaction->number, -1);
            }

            foreach ($losses as $loss) {
                $compensation = -$loss->difference * $loss->purchase_price_snapshot;
                $supplierId = $loss->placement->product->supplier_id;
                $supplierBucket($supplierId);
                $label = 'Selisih opname '.$loss->opname->code.' · '.$loss->placement->product->name.' × '.(-$loss->difference);
                $totals['stock_loss'] += $compensation;
                $add($suppliers[$supplierId], 'gross', $compensation, PayoutLineSource::StockLoss, $loss, $label);
                $add($manager, 'deductions', $compensation, PayoutLineSource::StockLoss, $loss, $label, -1);
            }

            foreach ($period->adjustments()->get() as $adjustment) {
                $supplierBucket($adjustment->supplier_id);
                $suppliers[$adjustment->supplier_id]['adjustments'] += $adjustment->amount;
                $suppliers[$adjustment->supplier_id]['lines'][] = [
                    'source' => PayoutLineSource::Adjustment, 'reference_type' => PayoutAdjustment::class,
                    'reference_id' => $adjustment->id, 'amount' => $adjustment->amount, 'description' => $adjustment->reason,
                ];
                $totals['adjustments'] += $adjustment->amount;
                $manager['adjustments'] -= $adjustment->amount;
                $manager['lines'][] = [
                    'source' => PayoutLineSource::Adjustment, 'reference_type' => PayoutAdjustment::class,
                    'reference_id' => $adjustment->id, 'amount' => -$adjustment->amount, 'description' => 'Lawan penyesuaian supplier: '.$adjustment->reason,
                ];
            }

            $carries = $this->carriedBalances($period);
            foreach (array_keys($carries) as $supplierId) {
                $supplierBucket($supplierId);
            }

            $supplierPayable = 0;
            $carryChange = 0;
            foreach ($suppliers as $supplierId => $bucket) {
                $carriedIn = $carries[$supplierId] ?? 0;
                $net = $bucket['gross'] - $bucket['deductions'] + $bucket['adjustments'] + $carriedIn;
                $payable = max(0, $net);
                $carriedOut = min(0, $net);
                $supplierPayable += $payable;
                $carryChange += $carriedOut - $carriedIn;

                $payout = $period->payouts()->create([
                    'recipient_type' => RecipientType::Supplier,
                    'supplier_id' => $supplierId,
                    'gross' => $bucket['gross'],
                    'deductions' => $bucket['deductions'],
                    'adjustments' => $bucket['adjustments'],
                    'carried_in' => $carriedIn,
                    'net' => $net,
                    'payable' => $payable,
                    'carried_out' => $carriedOut,
                    'status' => PayoutStatus::Unpaid,
                ]);
                if ($carriedIn !== 0) {
                    $bucket['lines'][] = ['source' => PayoutLineSource::Carry, 'reference_type' => null, 'reference_id' => null, 'amount' => $carriedIn, 'description' => 'Saldo terbawa dari periode sebelumnya'];
                }
                $payout->lines()->createMany($bucket['lines']);
            }

            $managerNet = $manager['gross'] - $manager['deductions'] + $manager['adjustments'];
            $managerPayout = $period->payouts()->create([
                'recipient_type' => RecipientType::Manager,
                'supplier_id' => null,
                'gross' => $manager['gross'],
                'deductions' => $manager['deductions'],
                'adjustments' => $manager['adjustments'],
                'net' => $managerNet,
                'payable' => max(0, $managerNet),
                'status' => PayoutStatus::Unpaid,
            ]);
            $managerPayout->lines()->createMany($manager['lines']);

            $left = $totals['qris_in'] - $totals['refunds_out'];
            $right = $supplierPayable + $managerNet + $carryChange;

            $period->fill([
                'summary' => [
                    'transactions' => $included->count(),
                    'held' => $candidates->count() - $included->count(),
                    'unfunded_count' => $claims->count(),
                    'flagged' => $included->filter(fn (Transaction $t): bool => $t->served_by_admin || $t->self_supplied)->count(),
                    'sales_total' => $totals['sales'],
                    'qris_in' => $totals['qris_in'],
                    'refunds_out' => $totals['refunds_out'],
                    'supplier_payable' => $supplierPayable,
                    'carry_change' => $carryChange,
                    'markup_net' => $totals['markup'] - $totals['markup_refunded'],
                    'cold_net' => $totals['cold'] - $totals['cold_refunded'],
                    'mdr' => $totals['mdr'],
                    'unfunded' => $totals['unfunded'],
                    'stock_loss' => $totals['stock_loss'],
                    'adjustments' => $totals['adjustments'],
                    'manager_income' => $managerNet,
                    'left' => $left,
                    'right' => $right,
                    'balanced' => $left === $right,
                ],
                'recalculated_at' => now(),
            ])->save();
        });

        if ($log) {
            $this->audit->log('payout.recalculated', $period, null, ['summary' => $period->summary], $user);
        }
    }

    /**
     * Saldo negatif supplier dari periode sebelumnya (FR-PCR-07).
     *
     * @return array<int, int>
     */
    public function carriedBalances(PayoutPeriod $period): array
    {
        $previous = PayoutPeriod::query()
            ->where('ends_at', '<', $period->starts_at->copy()->addSecond())
            ->where('id', '!=', $period->id)
            ->orderByDesc('ends_at')
            ->first();
        if ($previous === null) {
            return [];
        }

        return $previous->supplierPayouts()
            ->where('carried_out', '<', 0)
            ->pluck('carried_out', 'supplier_id')
            ->map(fn ($v): int => (int) $v)
            ->all();
    }

    public function addAdjustment(PayoutPeriod $period, Supplier $supplier, int $amount, string $reason, User $admin): PayoutAdjustment
    {
        if (! $period->isDraft()) {
            throw ValidationException::withMessages(['amount' => 'Penyesuaian hanya bisa ditambah saat draf.']);
        }
        if ($amount === 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal penyesuaian tidak boleh Rp0.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penyesuaian wajib diisi.']);
        }

        $adjustment = $period->adjustments()->create([
            'supplier_id' => $supplier->id,
            'amount' => $amount,
            'reason' => $reason,
            'created_by' => $admin->id,
        ]);
        $this->audit->log('payout.adjustment_added', $adjustment, null, [
            'period' => $period->code, 'supplier' => $supplier->code, 'amount' => $amount, 'reason' => $reason,
        ], $admin);
        $this->recalculate($period, $admin, false);

        return $adjustment;
    }

    public function removeAdjustment(PayoutAdjustment $adjustment, User $admin): void
    {
        $period = $adjustment->period;
        if (! $period->isDraft()) {
            throw ValidationException::withMessages(['adjustment' => 'Penyesuaian hanya bisa dihapus saat draf.']);
        }
        $this->audit->log('payout.adjustment_removed', $adjustment, [
            'supplier_id' => $adjustment->supplier_id, 'amount' => $adjustment->amount, 'reason' => $adjustment->reason,
        ], null, $admin);
        $adjustment->delete();
        $this->recalculate($period, $admin, false);
    }

    /**
     * @return list<string> tanggal (Y-m-d) dalam periode yang belum ditutup
     */
    public function unclosedDays(PayoutPeriod $period): array
    {
        $closed = ReconciliationDay::query()
            ->where('status', ReconDayStatus::Closed)
            ->whereDate('date', '>=', $period->starts_at->toDateString())
            ->whereDate('date', '<=', $period->ends_at->toDateString())
            ->get()
            ->map(fn (ReconciliationDay $d): string => $d->date->toDateString())
            ->all();

        $missing = [];
        for ($date = $period->starts_at->copy()->startOfDay(); $date->lte($period->ends_at); $date->addDay()) {
            if (! in_array($date->toDateString(), $closed, true)) {
                $missing[] = $date->toDateString();
            }
        }

        return $missing;
    }

    /**
     * Ajukan ke Dosen. Ditolak jika ada tanggal belum ditutup atau invarian tidak seimbang (FR-PCR-04).
     */
    public function submit(PayoutPeriod $period, User $admin): void
    {
        $this->recalculate($period, $admin, false);
        $period->refresh();

        $missing = $this->unclosedDays($period);
        if ($missing !== []) {
            throw ValidationException::withMessages([
                'period' => 'Masih ada '.count($missing).' tanggal yang belum direkonsiliasi: '.implode(', ', array_map('wib_date', $missing)).'.',
            ]);
        }
        $summary = $period->summary ?? [];
        if (! ($summary['balanced'] ?? false)) {
            throw ValidationException::withMessages([
                'period' => 'Invarian tidak seimbang: dana masuk − refund '.rupiah((int) ($summary['left'] ?? 0)).' ≠ pencairan + pendapatan pengelola + saldo terbawa '.rupiah((int) ($summary['right'] ?? 0)).'.',
            ]);
        }

        $period->fill([
            'status' => PayoutPeriodStatus::Submitted,
            'submitted_by' => $admin->id,
            'submitted_at' => now(),
            'rejection_note' => null,
            'has_conflict' => false,
        ])->save();
        $this->audit->log('payout.submitted', $period, ['status' => 'draft'], ['status' => 'submitted', 'summary' => $summary], $admin);
    }

    /**
     * Dosen juga penerima di periode ini (identity_number sama dengan supplier), PRD 4.3.
     */
    public function hasConflict(PayoutPeriod $period, User $dosen): bool
    {
        if ($dosen->identity_number === null || $dosen->identity_number === '') {
            return false;
        }

        return $period->supplierPayouts()
            ->whereHas('supplier', fn ($q) => $q->where('identity_number', $dosen->identity_number))
            ->exists();
    }

    public function decide(PayoutPeriod $period, User $dosen, bool $approve, ?string $note): void
    {
        if ($period->status !== PayoutPeriodStatus::Submitted) {
            throw ValidationException::withMessages(['period' => 'Pencairan ini tidak sedang diajukan.']);
        }
        $conflict = $this->hasConflict($period, $dosen);
        if ($approve && $conflict && trim((string) $note) === '') {
            throw ValidationException::withMessages(['note' => 'Anda juga penerima di periode ini, jadi catatan wajib diisi.']);
        }
        if (! $approve && trim((string) $note) === '') {
            throw ValidationException::withMessages(['note' => 'Tulis alasan penolakan agar Admin bisa memperbaiki draf.']);
        }

        DB::transaction(function () use ($period, $dosen, $approve, $note, $conflict): void {
            if ($approve) {
                foreach ($period->supplierPayouts()->with('supplier.bankAccount')->get() as $payout) {
                    $bank = $payout->supplier?->bankAccount;
                    $previous = Payout::query()
                        ->where('supplier_id', $payout->supplier_id)
                        ->where('recipient_type', RecipientType::Supplier)
                        ->where('payout_period_id', '!=', $period->id)
                        ->whereNotNull('account_number')
                        ->whereHas('period', fn ($q) => $q->whereIn('status', ['approved', 'partially_paid', 'completed']))
                        ->latest('id')
                        ->first();
                    $changed = $previous !== null && $bank !== null && (
                        $previous->account_number !== $bank->account_number
                        || $previous->bank_name !== $bank->bank_name
                        || $previous->account_holder !== $bank->account_holder
                    );
                    $payout->fill([
                        'bank_name' => $bank?->bank_name,
                        'account_number' => $bank?->account_number,
                        'account_holder' => $bank?->account_holder,
                        'bank_changed' => $changed,
                    ])->save();
                }

                $period->fill([
                    'status' => PayoutPeriodStatus::Approved,
                    'approved_by' => $dosen->id,
                    'approved_at' => now(),
                    'decision_note' => $note,
                    'has_conflict' => $conflict,
                ])->save();
                $this->refreshStatus($period);
            } else {
                $period->fill([
                    'status' => PayoutPeriodStatus::Draft,
                    'rejection_note' => $note,
                    'decision_note' => $note,
                    'submitted_at' => null,
                    'submitted_by' => null,
                ])->save();
            }

            $this->audit->log($approve ? 'payout.approved' : 'payout.rejected', $period, ['status' => 'submitted'], [
                'status' => $period->status->value,
                'note' => $note,
                'conflict' => $conflict,
            ], $dosen);
        });
    }

    /**
     * @param  array{status:string, paid_at:string, transfer_fee:int, proof_path:?string, note?:?string}  $data
     */
    public function recordTransfer(Payout $payout, User $admin, array $data): void
    {
        $period = $payout->period;
        if (! $period->isLocked()) {
            throw ValidationException::withMessages(['payout' => 'Transfer hanya dicatat setelah pencairan disetujui Dosen.']);
        }
        if ($payout->recipient_type !== RecipientType::Supplier) {
            throw ValidationException::withMessages(['payout' => 'Baris pengelola tidak ditransfer.']);
        }

        $payout->fill([
            'status' => PayoutStatus::from($data['status']),
            'paid_at' => $data['paid_at'],
            'transfer_fee' => $data['transfer_fee'],
            'proof_path' => $data['proof_path'] ?? $payout->proof_path,
            'paid_by' => $admin->id,
            'note' => $data['note'] ?? null,
        ])->save();
        $this->audit->log('payout.transfer_recorded', $payout, null, [
            'period' => $period->code,
            'supplier' => $payout->supplier?->code,
            'status' => $data['status'],
            'payable' => $payout->payable,
            'transfer_fee' => $data['transfer_fee'],
        ], $admin);

        $this->refreshStatus($period);
    }

    /**
     * SELESAI jika semua supplier dengan nilai > Rp0 sudah dibayar; selain itu DIBAYAR_SEBAGIAN (FR-PCR-06).
     */
    public function refreshStatus(PayoutPeriod $period): void
    {
        $due = $period->supplierPayouts()->where('payable', '>', 0)->get();
        $allPaid = $due->every(fn (Payout $p): bool => $p->status === PayoutStatus::Paid);
        $anyRecorded = $due->contains(fn (Payout $p): bool => $p->status !== PayoutStatus::Unpaid);

        $status = match (true) {
            $allPaid => PayoutPeriodStatus::Completed,
            $anyRecorded => PayoutPeriodStatus::PartiallyPaid,
            default => PayoutPeriodStatus::Approved,
        };
        if ($period->status !== $status) {
            $period->status = $status;
            $period->save();
        }
    }

    /**
     * @param  array{bank_name:string, account_number:string, account_holder:string}  $bank
     */
    public function requestBankCorrection(Payout $payout, User $admin, array $bank, string $reason): BankAccountCorrection
    {
        if (! $payout->period->isLocked()) {
            throw ValidationException::withMessages(['payout' => 'Sebelum disetujui, perbaiki rekening lewat data supplier.']);
        }
        if ($payout->corrections()->where('status', RequestStatus::Requested)->exists()) {
            throw ValidationException::withMessages(['payout' => 'Masih ada koreksi rekening yang menunggu keputusan Dosen.']);
        }

        $correction = $payout->corrections()->create([...$bank, 'reason' => $reason, 'requested_by' => $admin->id, 'status' => RequestStatus::Requested]);
        $this->audit->log('payout.bank_correction_requested', $correction, [
            'bank_name' => $payout->bank_name, 'account_number' => $payout->account_number, 'account_holder' => $payout->account_holder,
        ], [...$bank, 'reason' => $reason], $admin);

        return $correction;
    }

    public function decideBankCorrection(BankAccountCorrection $correction, User $dosen, bool $approve, ?string $note): void
    {
        if ($correction->status !== RequestStatus::Requested) {
            throw ValidationException::withMessages(['correction' => 'Koreksi ini sudah diputuskan.']);
        }

        DB::transaction(function () use ($correction, $dosen, $approve, $note): void {
            $correction->fill([
                'status' => $approve ? RequestStatus::Approved : RequestStatus::Rejected,
                'decided_by' => $dosen->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ])->save();
            if ($approve) {
                $correction->payout->fill([
                    'bank_name' => $correction->bank_name,
                    'account_number' => $correction->account_number,
                    'account_holder' => $correction->account_holder,
                    'bank_changed' => true,
                ])->save();
            }
            $this->audit->log($approve ? 'payout.bank_correction_approved' : 'payout.bank_correction_rejected', $correction, null, [
                'status' => $correction->status->value, 'note' => $note,
            ], $dosen);
        });
    }

    /**
     * Jumlah transaksi yang tertahan (belum cocok) sampai akhir periode.
     */
    public function heldTransactionsCount(PayoutPeriod $period): int
    {
        return Transaction::query()
            ->whereNull('payout_period_id')
            ->where('paid_at', '<=', $period->ends_at)
            ->where('status', '!=', TransactionStatus::Refunded)
            ->count();
    }
}

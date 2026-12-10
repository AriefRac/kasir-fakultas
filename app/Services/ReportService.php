<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Enums\MutationStatus;
use App\Enums\OpnameStatus;
use App\Enums\PayoutLineSource;
use App\Enums\PayoutStatus;
use App\Enums\RecipientType;
use App\Enums\ReconStatus;
use App\Models\AuditLog;
use App\Models\BankMutation;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\PayoutPeriod;
use App\Models\StockOpnameLine;
use App\Models\Supplier;
use App\Models\TransactionItem;
use App\Models\UnfundedClaim;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Laporan PDF & CSV (PRD bagian 7, FR-LAP-01..04).
 *
 * Setiap laporan menghasilkan array:
 * code, slug, title, columns [key => [label, type]], rows, totals, meta, sections, filterLabel, date, draft, signature.
 * type kolom: text | money | int | datetime | date | bool.
 */
class ReportService
{
    /** @var array<string, array{title:string, slug:string, filters:list<string>, csvOnly?:bool}> */
    public const CATALOG = [
        'LAP-01' => ['title' => 'Penjualan Harian / per Kasir', 'slug' => 'penjualan', 'filters' => ['from', 'to', 'cashier']],
        'LAP-02' => ['title' => 'Margin Pengelola', 'slug' => 'margin-pengelola', 'filters' => ['from', 'to']],
        'LAP-03' => ['title' => 'Rekap Pencairan Mingguan', 'slug' => 'rekap-pencairan', 'filters' => ['period']],
        'LAP-04' => ['title' => 'Slip Pencairan Supplier', 'slug' => 'slip-supplier', 'filters' => ['period', 'supplier']],
        'LAP-08' => ['title' => 'Rekonsiliasi QRIS', 'slug' => 'rekonsiliasi-qris', 'filters' => ['from', 'to']],
        'LAP-09' => ['title' => 'Log Aktivitas', 'slug' => 'log-aktivitas', 'filters' => ['from', 'to', 'action'], 'csvOnly' => true],
    ];

    public function __construct(private Settings $settings) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function build(string $code, array $filters, User $user): array
    {
        return match ($code) {
            'LAP-01' => $this->sales($filters, $user),
            'LAP-02' => $this->margin($filters),
            'LAP-03' => $this->payoutRecap($filters),
            'LAP-04' => $this->supplierSlip($filters),
            'LAP-08' => $this->reconciliation($filters),
            'LAP-09' => $this->activity($filters),
            default => abort(404),
        };
    }

    /**
     * `<ID>_<nama-laporan>_<filter>_<YYYYMMDD>.<ext>` (PRD 7.4).
     *
     * @param  array<string, mixed>  $report
     */
    public function filename(array $report, string $extension): string
    {
        $filter = trim((string) preg_replace('/[^A-Za-z0-9\-]+/', '-', Str::ascii($report['filterLabel'])), '-');

        return $report['code'].'_'.$report['slug'].'_'.$filter.'_'.$report['date']->format('Ymd').'.'.$extension;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(array $filters): array
    {
        $from = Carbon::parse($filters['from'] ?? today()->toDateString())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? $from->toDateString())->endOfDay();
        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to' => 'Tanggal akhir harus setelah tanggal awal.']);
        }

        return [$from, $to];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function sales(array $filters, User $user): array
    {
        [$from, $to] = $this->range($filters);
        $cashierId = $user->isKasir() ? $user->id : (! empty($filters['cashier']) ? (int) $filters['cashier'] : null);
        $cashier = $cashierId ? User::query()->find($cashierId) : null;

        $items = TransactionItem::query()
            ->with(['transaction.cashier', 'transaction.payments'])
            ->whereHas('transaction', fn ($q) => $q->whereBetween('paid_at', [$from, $to])->when($cashierId, fn ($w) => $w->where('cashier_id', $cashierId)))
            ->get()
            ->sortBy(fn (TransactionItem $i) => $i->transaction->paid_at->timestamp.'-'.$i->id);

        $rows = $items->map(fn (TransactionItem $i) => [
            'number' => $i->transaction->number,
            'paid_at' => $i->transaction->paid_at,
            'cashier' => $i->transaction->cashier->name,
            'item' => $i->product_name,
            'showcase' => $i->showcase_name.($i->is_cold ? ' (dingin)' : ''),
            'qty' => $i->qty,
            'price' => $i->final_selling_price,
            'subtotal' => $i->subtotal,
            'status' => $i->transaction->status->label(),
        ])->values()->all();

        $transactions = $items->pluck('transaction')->unique('id');

        return $this->report('LAP-01', [
            'columns' => [
                'number' => ['No. transaksi', 'text'], 'paid_at' => ['Waktu', 'datetime'], 'cashier' => ['Kasir', 'text'],
                'item' => ['Item', 'text'], 'showcase' => ['Showcase', 'text'], 'qty' => ['Qty', 'int'],
                'price' => ['Harga jual akhir', 'money'], 'subtotal' => ['Subtotal', 'money'], 'status' => ['Status', 'text'],
            ],
            'rows' => $rows,
            'totals' => ['number' => 'Total', 'qty' => $items->sum('qty'), 'subtotal' => $items->sum('subtotal')],
            'meta' => [
                'Periode' => wib_date($from).' – '.wib_date($to),
                'Kasir' => $cashier->name ?? 'Semua',
                'Jumlah transaksi' => (string) $transactions->count(),
                'Total QRIS LUNAS' => rupiah($transactions->sum('total')),
            ],
            'filterLabel' => ($cashier->username ?? 'semua').'-'.$from->format('Ymd').'-'.$to->format('Ymd'),
            'date' => $to,
            'orientation' => 'landscape',
        ]);
    }

    /**
     * LAP-02 Margin Pengelola (PRD 7.1): satu baris per produk × supplier × harga (harga jual dasar,
     * komisi per unit, total komisi, biaya dingin terpisah), lalu baris pengurang margin
     * (MDR, TANPA_DANA, ganti rugi selisih opname, biaya transfer) agar CSV juga memuat margin bersih.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function margin(array $filters): array
    {
        [$from, $to] = $this->range($filters);

        $items = TransactionItem::query()->with('supplier', 'transaction')
            ->whereHas('transaction', fn ($q) => $q->whereBetween('paid_at', [$from, $to]))->get();

        /** @var array<string, array{product: string, supplier: string, qty: int, base_price: int, commission_unit: int, commission_total: int, cold_total: int}> $groups */
        $groups = [];
        foreach ($items as $item) {
            $key = $item->product_id.'|'.$item->supplier_id.'|'.$item->base_selling_price.'|'.$item->commission_unit;
            $groups[$key] ??= [
                'product' => $item->product_name, 'supplier' => $item->supplier->name, 'qty' => 0,
                'base_price' => $item->base_selling_price, 'commission_unit' => $item->commission_unit, 'commission_total' => 0, 'cold_total' => 0,
            ];
            $groups[$key]['qty'] += $item->qty;
            $groups[$key]['commission_total'] += $item->commission_unit * $item->qty;
            $groups[$key]['cold_total'] += $item->cold_fee * $item->qty;
        }
        $productRows = collect($groups)->map(fn (array $g): array => $g + [
            'margin' => $g['commission_total'] + $g['cold_total'],
        ])->sortBy(fn (array $g): string => $g['product'].'|'.$g['supplier'])->values();

        $mdrBp = $this->settings->int('mdr_bp');
        $mdr = (int) $items->pluck('transaction')->unique('id')->sum(fn ($t) => Money::percentOf($t->total, $mdrBp));
        $unfunded = (int) UnfundedClaim::query()->where('status', ClaimStatus::Approved)->whereBetween('decided_at', [$from, $to])->sum('amount');
        $stockLoss = (int) StockOpnameLine::query()->where('difference', '<', 0)->whereHas('opname', fn ($q) => $q->where('status', OpnameStatus::Approved)->whereBetween('approved_at', [$from, $to]))
            ->get()->sum(fn ($l) => -$l->difference * $l->purchase_price_snapshot);
        $transferFees = (int) Payout::query()->whereBetween('paid_at', [$from, $to])->sum('transfer_fee');

        $commission = (int) $productRows->sum('commission_total');
        $cold = (int) $productRows->sum('cold_total');
        $netMargin = $commission + $cold - $mdr - $unfunded - $stockLoss - $transferFees;

        $deductions = [
            'MDR QRIS' => $mdr,
            'Kerugian TANPA_DANA' => $unfunded,
            'Ganti rugi selisih opname' => $stockLoss,
            'Biaya transfer' => $transferFees,
        ];
        $rows = $productRows->all();
        foreach ($deductions as $label => $amount) {
            $rows[] = [
                'product' => $label, 'supplier' => null, 'qty' => null, 'base_price' => null,
                'commission_unit' => null, 'commission_total' => null, 'cold_total' => null, 'margin' => -$amount,
            ];
        }

        return $this->report('LAP-02', [
            'columns' => [
                'product' => ['Produk', 'text'], 'supplier' => ['Supplier', 'text'], 'qty' => ['Qty', 'int'],
                'base_price' => ['Harga jual dasar', 'money'], 'commission_unit' => ['Komisi/unit', 'money'], 'commission_total' => ['Total komisi', 'money'],
                'cold_total' => ['Biaya dingin', 'money'], 'margin' => ['Margin', 'money'],
            ],
            'rows' => $rows,
            'totals' => [
                'product' => 'Margin bersih', 'qty' => (int) $productRows->sum('qty'), 'commission_total' => $commission,
                'cold_total' => $cold, 'margin' => $netMargin,
            ],
            'meta' => ['Periode' => wib_date($from).' – '.wib_date($to)],
            'sections' => [[
                'title' => 'Margin bersih',
                'items' => [
                    'Total komisi' => rupiah($commission),
                    'Biaya dingin' => rupiah($cold),
                    'MDR QRIS' => rupiah(-$mdr),
                    'Kerugian TANPA_DANA' => rupiah(-$unfunded),
                    'Ganti rugi selisih opname' => rupiah(-$stockLoss),
                    'Biaya transfer' => rupiah(-$transferFees),
                    'Margin bersih' => rupiah($netMargin),
                ],
            ]],
            'filterLabel' => $from->format('Ymd').'-'.$to->format('Ymd'),
            'date' => $to,
            'orientation' => 'landscape',
        ]);
    }

    /**
     * Dibaca dari snapshot payouts; untuk periode DISETUJUI angka tidak dihitung ulang (FR-LAP-04).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function payoutRecap(array $filters): array
    {
        $period = $this->period($filters);
        $period->load(['payouts.supplier', 'adjustments.supplier', 'submitter', 'approver']);
        $s = $period->summary ?? [];

        $rows = $period->payouts->sortBy(fn (Payout $p) => ($p->recipient_type === RecipientType::Manager ? 'z' : 'a').($p->supplier->name ?? ''))->map(fn (Payout $p) => [
            'type' => $p->recipient_type->label(),
            'name' => $p->recipientName(),
            'bank' => $p->recipient_type === RecipientType::Manager ? '-' : trim(($p->bank_name ?? $p->supplier->bankAccount->bank_name ?? '').' '.($p->account_number ?? $p->supplier->bankAccount->account_number ?? '').(($p->account_holder ?? $p->supplier->bankAccount->account_holder) ? ' a.n. '.($p->account_holder ?? $p->supplier->bankAccount->account_holder) : '')),
            'bank_changed' => $p->bank_changed,
            'gross' => $p->gross,
            'deductions' => -$p->deductions,
            'adjustments' => $p->adjustments,
            'amount' => $p->net,
            'status' => $p->recipient_type === RecipientType::Manager ? 'Dana usaha' : ($p->net > 0 ? $p->status->label() : 'Rp0'),
            'paid_at' => $p->paid_at,
        ])->values()->all();

        $sections = [[
            'title' => 'Cek invarian',
            'items' => [
                'QRIS masuk (bersih)' => rupiah($s['left'] ?? 0),
                'Diterima supplier' => rupiah($s['supplier_net'] ?? 0),
                'Pendapatan pengelola' => rupiah($s['manager_income'] ?? 0),
                'Diterima supplier + pengelola' => rupiah($s['right'] ?? 0),
                'Status' => ($s['balanced'] ?? false) ? 'Seimbang' : 'TIDAK SEIMBANG',
                'Komisi / biaya dingin' => rupiah($s['commission'] ?? 0).' / '.rupiah($s['cold_fee'] ?? 0),
                'MDR / TANPA_DANA' => rupiah($s['mdr'] ?? 0).' / '.rupiah($s['unfunded'] ?? 0),
                'Transaksi masuk / ditahan' => ($s['transactions'] ?? 0).' / '.($s['held'] ?? 0),
                'TANPA_DANA / ditandai LAP-08' => ($s['unfunded_count'] ?? 0).' / '.($s['flagged'] ?? 0),
            ],
        ]];
        if ($period->adjustments->isNotEmpty()) {
            $sections[] = ['title' => 'Penyesuaian manual', 'items' => $period->adjustments->mapWithKeys(fn ($a) => [$a->supplier->name.' · '.$a->reason => rupiah($a->amount)])->all()];
        }
        if ($period->has_conflict || $period->decision_note) {
            $sections[] = ['title' => 'Catatan Dosen Pengawas', 'items' => [($period->has_conflict ? 'Konflik kepentingan' : 'Catatan') => (string) $period->decision_note]];
        }

        return $this->report('LAP-03', [
            'columns' => [
                'type' => ['Jenis', 'text'], 'name' => ['Penerima', 'text'], 'bank' => ['Rekening / e-wallet', 'text'], 'bank_changed' => ['Rek. berubah', 'bool'],
                'gross' => ['Kotor', 'money'], 'deductions' => ['Potongan', 'money'], 'adjustments' => ['Penyesuaian', 'money'],
                'amount' => ['Diterima', 'money'],
                'status' => ['Status', 'text'], 'paid_at' => ['Tgl bayar', 'datetime'],
            ],
            'rows' => $rows,
            'totals' => ['type' => 'Total supplier', 'amount' => (int) $period->payouts->where('recipient_type', RecipientType::Supplier)->sum('net')],
            'meta' => $this->periodMeta($period),
            'sections' => $sections,
            'filterLabel' => $period->code,
            'date' => $period->pay_date,
            'draft' => ! $period->isLocked(),
            'signature' => $this->signature($period),
            'orientation' => 'landscape',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function supplierSlip(array $filters): array
    {
        $period = $this->period($filters);
        if (empty($filters['supplier'])) {
            throw ValidationException::withMessages(['supplier' => 'Pilih supplier.']);
        }
        $supplier = Supplier::query()->findOrFail((int) $filters['supplier']);
        $payout = $period->payouts()->with('lines')->where('recipient_type', RecipientType::Supplier)->where('supplier_id', $supplier->id)->first();
        if ($payout === null) {
            throw ValidationException::withMessages(['supplier' => 'Supplier ini tidak punya pencairan di periode '.$period->code.'.']);
        }

        $itemIds = $payout->lines->where('source', PayoutLineSource::BaseSales)->pluck('reference_id');
        $items = TransactionItem::query()->whereIn('id', $itemIds)->get();
        $rows = $items->groupBy(fn ($i) => $i->product_name.'|'.$i->showcase_name.'|'.$i->base_selling_price.'|'.$i->commission_unit)->map(fn ($group) => [
            'product' => $group->first()->product_name,
            'showcase' => $group->first()->showcase_name.($group->first()->is_cold ? ' (dingin)' : ''),
            'qty' => (int) $group->sum('qty'),
            'base_price' => $group->first()->base_selling_price,
            'base_total' => (int) $group->sum(fn ($i) => $i->base_selling_price * $i->qty),
            'commission' => -(int) $group->sum(fn ($i) => $i->commission_unit * $i->qty),
            'amount' => (int) $group->sum(fn ($i) => $i->supplier_net_unit * $i->qty),
        ])->sortBy(fn (array $row): string => $row['product'].'|'.$row['showcase'])->values()->all();

        foreach ($payout->lines->whereNotIn('source', [PayoutLineSource::BaseSales, PayoutLineSource::Commission]) as $line) {
            $rows[] = ['product' => $line->source->label(), 'showcase' => $line->description, 'qty' => null, 'base_price' => null, 'base_total' => null, 'commission' => null, 'amount' => $line->amount];
        }

        $baseSales = (int) $payout->lines->where('source', PayoutLineSource::BaseSales)->sum('amount');
        $stockLoss = (int) $payout->lines->where('source', PayoutLineSource::StockLoss)->sum('amount');
        $summary = [
            'Total penjualan dasar' => rupiah($baseSales),
            'Potongan komisi' => rupiah(-$payout->deductions),
            'Hak bersih supplier' => rupiah($baseSales - $payout->deductions),
        ];
        if ($stockLoss !== 0) {
            $summary['Ganti rugi selisih opname'] = rupiah($stockLoss);
        }
        $summary['Penyesuaian'] = rupiah($payout->adjustments);
        $summary['Diterima'] = rupiah($payout->net);

        $bank = $period->isLocked() ? trim($payout->bank_name.' '.$payout->account_number.' a.n. '.$payout->account_holder) : ($supplier->bankAccount ? $supplier->bankAccount->bank_name.' '.$supplier->bankAccount->account_number.' a.n. '.$supplier->bankAccount->account_holder : '-');

        return $this->report('LAP-04', [
            'columns' => [
                'product' => ['Produk / rincian', 'text'], 'showcase' => ['Showcase / keterangan', 'text'], 'qty' => ['Qty terjual', 'int'],
                'base_price' => ['Harga jual dasar', 'money'], 'base_total' => ['Total penjualan dasar', 'money'],
                'commission' => ['Potongan komisi', 'money'], 'amount' => ['Hak bersih', 'money'],
            ],
            'rows' => $rows,
            'totals' => ['product' => 'Diterima', 'qty' => (int) $items->sum('qty'), 'base_total' => $baseSales, 'commission' => -$payout->deductions, 'amount' => $payout->net],
            'meta' => $this->periodMeta($period) + [
                'Supplier' => $supplier->code.' · '.$supplier->name,
                'Rekening / e-wallet' => $bank,
                'Status transfer' => $payout->net > 0 ? $payout->status->label().($payout->paid_at ? ', '.wib_datetime($payout->paid_at) : '') : 'Tidak ada transfer',
            ],
            'sections' => [[
                'title' => 'Ringkasan',
                'items' => $summary,
            ]],
            'filterLabel' => $supplier->code,
            'date' => $period->pay_date,
            'draft' => ! $period->isLocked(),
            'signature' => $this->signature($period),
            'paper' => 'a5',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function reconciliation(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $payments = Payment::query()->with(['transaction.cashier', 'transaction.unfundedClaims', 'transaction.payments', 'mutation'])
            ->whereBetween('confirmed_at', [$from, $to])->orderBy('confirmed_at')->get();

        $rows = $payments->map(function (Payment $p) {
            $t = $p->transaction;
            $flags = array_filter([
                $t->served_by_admin ? 'Dilayani Admin' : null,
                $t->self_supplied ? 'Barang milik kasir' : null,
                $t->payout_period_id === null && ! $t->isSettled() ? 'Ditahan' : null,
                $t->approvedUnfundedAmount() > 0 ? 'TANPA_DANA '.Money::number($t->approvedUnfundedAmount()) : null,
            ]);

            return [
                'time' => $p->confirmed_at, 'number' => $t->number, 'cashier' => $t->cashier->name, 'amount' => $p->amount,
                'reference' => $p->mutation?->merchant_ref, 'status' => $p->recon_status->label(), 'mutation' => $p->mutation?->amount,
                'difference' => $p->mutation ? $p->mutation->amount - $p->amount : ($p->recon_status === ReconStatus::NoMutation ? -$p->amount : null),
                'flags' => implode(', ', $flags),
            ];
        })->all();

        foreach (BankMutation::query()->whereNull('payment_id')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get() as $m) {
            $rows[] = [
                'time' => $m->occurred_at ?? $m->date, 'number' => '-', 'cashier' => '-', 'amount' => null, 'reference' => $m->merchant_ref,
                'status' => $m->status === MutationStatus::Unidentified ? 'Mutasi tanpa transaksi (belum teridentifikasi)' : $m->status->label(),
                'mutation' => $m->amount, 'difference' => $m->amount, 'flags' => (string) $m->note,
            ];
        }

        return $this->report('LAP-08', [
            'columns' => [
                'time' => ['Waktu', 'datetime'], 'number' => ['Transaksi', 'text'], 'cashier' => ['Kasir', 'text'], 'amount' => ['Nominal sistem', 'money'],
                'reference' => ['No. ref mutasi', 'text'], 'status' => ['Status', 'text'], 'mutation' => ['Mutasi', 'money'], 'difference' => ['Selisih', 'money'], 'flags' => ['Tanda', 'text'],
            ],
            'rows' => $rows,
            'totals' => ['time' => 'Total', 'amount' => $payments->sum('amount'), 'mutation' => collect($rows)->sum('mutation')],
            'meta' => [
                'Periode' => wib_date($from).' – '.wib_date($to),
                'Cocok / perlu tinjauan / tanpa mutasi / belum dicek' => implode(' / ', array_map(
                    fn (ReconStatus $status): int => $payments->where('recon_status', $status)->count(),
                    [ReconStatus::Matched, ReconStatus::NeedsReview, ReconStatus::NoMutation, ReconStatus::Unreconciled],
                )),
            ],
            'filterLabel' => $from->format('Ymd').'-'.$to->format('Ymd'),
            'date' => $to,
            'orientation' => 'landscape',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function activity(array $filters): array
    {
        [$from, $to] = $this->range($filters);
        $logs = AuditLog::query()->with('user')->whereBetween('created_at', [$from, $to])
            ->when(! empty($filters['action']), fn ($q) => $q->where('action', $filters['action']))
            ->orderBy('created_at')->get();

        return $this->report('LAP-09', [
            'columns' => ['time' => ['Waktu', 'datetime'], 'user' => ['Pengguna', 'text'], 'action' => ['Aksi', 'text'], 'subject' => ['Data', 'text'], 'before' => ['Sebelum', 'text'], 'after' => ['Sesudah', 'text'], 'ip' => ['IP', 'text']],
            'rows' => $logs->map(fn (AuditLog $l) => [
                'time' => $l->created_at, 'user' => $l->user->username ?? 'sistem', 'action' => $l->action,
                'subject' => $l->auditable_type ? class_basename($l->auditable_type).'#'.$l->auditable_id : '',
                'before' => $l->before ? json_encode($l->before, JSON_UNESCAPED_UNICODE) : '', 'after' => $l->after ? json_encode($l->after, JSON_UNESCAPED_UNICODE) : '', 'ip' => (string) $l->ip,
            ])->all(),
            'totals' => [],
            'meta' => ['Periode' => wib_date($from).' – '.wib_date($to)],
            'filterLabel' => $from->format('Ymd').'-'.$to->format('Ymd'),
            'date' => $to,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function period(array $filters): PayoutPeriod
    {
        if (empty($filters['period'])) {
            throw ValidationException::withMessages(['period' => 'Pilih periode pencairan.']);
        }

        return PayoutPeriod::query()->findOrFail((int) $filters['period']);
    }

    /**
     * @return array<string, string>
     */
    private function periodMeta(PayoutPeriod $period): array
    {
        return [
            'Periode' => $period->code.' · '.wib_datetime($period->starts_at).' – '.wib_datetime($period->ends_at).' WIB',
            'Tanggal bayar' => wib_date($period->pay_date),
            'Status' => $period->status->label(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function signature(PayoutPeriod $period): array
    {
        return [
            'maker' => $period->submitter->name ?? '',
            'approver' => $period->approver->name ?? (string) $this->settings->get('report_signer_name'),
            'approved_at' => $period->approved_at ? wib_datetime($period->approved_at).' WIB' : 'Belum disetujui',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function report(string $code, array $data): array
    {
        return array_merge([
            'code' => $code,
            'slug' => self::CATALOG[$code]['slug'],
            'title' => $code.' '.self::CATALOG[$code]['title'],
            'sections' => [],
            'draft' => false,
            'signature' => null,
            'orientation' => 'portrait',
            'paper' => 'a4',
        ], $data);
    }

    /**
     * Nilai sel untuk CSV (PRD 7.3): angka polos, tanggal ISO. Teks berawalan `=`, `+`, `-`, `@`
     * (mis. dari CSV GoPay yang diimpor) diberi prefix `'` agar tidak dieksekusi sebagai formula (design §12 no. 3).
     */
    public static function csvValue(mixed $value, string $type): string
    {
        return match (true) {
            $value === null => '',
            $type === 'bool' => $value ? 'ya' : 'tidak',
            $value instanceof \DateTimeInterface => $type === 'date' ? $value->format('Y-m-d') : $value->format('Y-m-d H:i:s'),
            $type === 'text' && preg_match('/^[=+\-@\t\r]./s', (string) $value) === 1 => "'".$value,
            default => (string) $value,
        };
    }

    /**
     * Nilai sel untuk PDF: rupiah `Rp16.600`, tanggal WIB.
     */
    public static function pdfValue(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return $type === 'money' || $type === 'int' ? '' : '-';
        }

        return match ($type) {
            'money' => rupiah((int) $value),
            'int' => number_format((int) $value, 0, ',', '.'),
            'datetime' => $value instanceof \DateTimeInterface ? wib_datetime($value) : (string) $value,
            'date' => $value instanceof \DateTimeInterface ? wib_date($value) : (string) $value,
            'bool' => $value ? 'Ya' : '-',
            default => (string) $value,
        };
    }

    /**
     * @return list<PayoutStatus>
     */
    public static function paidStatuses(): array
    {
        return [PayoutStatus::Paid];
    }
}

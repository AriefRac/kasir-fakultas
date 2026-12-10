<?php

namespace App\Http\Controllers;

use App\Enums\MutationStatus;
use App\Enums\ReconDayStatus;
use App\Enums\ReconStatus;
use App\Models\AuditLog;
use App\Models\BankMutation;
use App\Models\Payment;
use App\Models\ReconciliationDay;
use App\Models\ReconImport;
use App\Models\Transaction;
use App\Services\CsvMutationImporter;
use App\Services\ReconciliationService;
use App\Services\Settings;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Rekonsiliasi QRIS harian (SCR-19, FR-REK-01, 02, 04–08).
 */
class ReconciliationController extends Controller
{
    public function __construct(private ReconciliationService $recon) {}

    public function index(Request $request, CsvMutationImporter $importer): View
    {
        Gate::authorize('view-finance');

        $from = Carbon::parse($request->input('from', today()->subDays(13)->toDateString()))->startOfDay();
        $to = Carbon::parse($request->input('to', today()->toDateString()))->startOfDay();

        $payments = Payment::query()
            ->whereBetween('confirmed_at', [$from, $to->copy()->endOfDay()])
            ->get(['amount', 'confirmed_at', 'recon_status'])
            ->groupBy(fn (Payment $p) => $p->confirmed_at->toDateString());
        $days = ReconciliationDay::query()->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->get()
            ->keyBy(fn (ReconciliationDay $d) => $d->date->toDateString());

        $rows = [];
        for ($date = $to->copy(); $date->gte($from); $date->subDay()) {
            $key = $date->toDateString();
            $group = $payments->get($key, collect());
            $day = $days->get($key);
            $system = (int) $group->sum('amount');
            $rows[] = [
                'date' => $date->copy(),
                'count' => $group->count(),
                'system' => $system,
                'merchant' => $day?->merchant_total,
                'difference' => $day?->merchant_total === null ? null : $day->merchant_total - $system,
                'unreconciled' => $group->whereIn('recon_status', [ReconStatus::Unreconciled, ReconStatus::NeedsReview])->count(),
                'no_mutation' => $group->where('recon_status', ReconStatus::NoMutation)->count(),
                'status' => $day->status ?? ReconDayStatus::Open,
            ];
        }

        return view('recon.index', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'unidentified' => BankMutation::query()->with('auditLog')->where('status', MutationStatus::Unidentified)->latest('date')->get(),
            'held' => Transaction::query()->whereNull('payout_period_id')->whereHas('payments', fn ($q) => $q->where('recon_status', '!=', ReconStatus::Matched))->count(),
            'csvMapping' => $importer->currentMapping(),
            'imports' => ReconImport::query()->with('importer')->latest('id')->limit(5)->get(),
        ]);
    }

    /**
     * Unggah CSV GoPay Merchant + pemetaan kolom (FR-REK-02, design §8.1, §12 no. 3).
     */
    public function import(Request $request, CsvMutationImporter $importer, Settings $settings): RedirectResponse
    {
        Gate::authorize('reconcile');
        $data = $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt', 'extensions:csv,txt'],
            'mapping' => ['required', 'array'],
            'mapping.occurred_at' => ['required', 'string', 'max:100'],
            'mapping.amount' => ['required', 'string', 'max:100'],
            'mapping.status' => ['required', 'string', 'max:100'],
            'mapping.success_value' => ['required', 'string', 'max:100'],
            'mapping.merchant_ref' => ['nullable', 'string', 'max:100'],
            'mapping.mdr_fee' => ['nullable', 'string', 'max:100'],
            'mapping.datetime_format' => ['required', 'string', 'max:50'],
        ], [], [
            'file' => 'file CSV',
            'mapping.occurred_at' => 'kolom waktu',
            'mapping.amount' => 'kolom nominal',
            'mapping.status' => 'kolom status',
            'mapping.success_value' => 'nilai status sukses',
            'mapping.merchant_ref' => 'kolom ID transaksi',
            'mapping.mdr_fee' => 'kolom biaya MDR',
            'mapping.datetime_format' => 'format waktu',
        ]);

        $import = $importer->import($request->file('file'), $data['mapping'], $request->user());
        if ($import->date_from !== null && $import->date_to !== null) {
            $minutes = $settings->int('recon_time_tolerance_minutes');
            $this->recon->autoMatch($import->date_from->copy()->startOfDay()->subMinutes($minutes), $import->date_to->copy()->endOfDay()->addMinutes($minutes), $request->user());
            $counts = $import->mutations()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
            $import->fill([
                'matched_count' => (int) ($counts[MutationStatus::Matched->value] ?? 0),
                'review_count' => (int) ($counts[MutationStatus::NeedsReview->value] ?? 0),
                'unidentified_count' => (int) ($counts[MutationStatus::Unidentified->value] ?? 0),
            ])->save();
        }

        return redirect()->route('recon.imports.show', $import)
            ->with('status', $import->rows_new.' mutasi baru diimpor, '.$import->rows_duplicate.' duplikat, '.$import->rows_skipped.' baris dilewati. '
                .$import->matched_count.' cocok otomatis, '.$import->review_count.' perlu tinjauan.');
    }

    public function showImport(ReconImport $import): View
    {
        Gate::authorize('view-finance');
        $import->load('importer');
        $mutations = $import->mutations()->orderBy('occurred_at')->get();
        $dates = $mutations->map(fn (BankMutation $mutation): string => $mutation->date->toDateString())->unique()->values()->all();

        return view('recon.import-show', [
            'import' => $import,
            'mutations' => $mutations,
            'closedDates' => $dates === [] ? collect() : ReconciliationDay::query()->where('status', ReconDayStatus::Closed)
                ->whereDate('date', '>=', min($dates))->whereDate('date', '<=', max($dates))->orderBy('date')->get()
                ->map(fn (ReconciliationDay $day): string => $day->date->toDateString())->toBase()
                ->filter(fn (string $date): bool => in_array($date, $dates, true))->values(),
        ]);
    }

    public function show(string $date): View
    {
        Gate::authorize('view-finance');
        $day = $this->recon->day($date);

        $payments = Payment::query()
            ->with(['transaction.items', 'transaction.cashier', 'transaction.unfundedClaims', 'mutation'])
            ->whereDate('confirmed_at', $day->date)
            ->orderBy('confirmed_at')
            ->get();

        return view('recon.show', [
            'day' => $day,
            'payments' => $payments,
            'mutations' => BankMutation::query()->with('auditLog')->whereDate('date', $day->date)->whereNull('payment_id')->get(),
            'cancellations' => AuditLog::query()->with('user')->where('action', 'pos.cancelled')->whereDate('created_at', $day->date)->latest()->get(),
            'canEdit' => Gate::allows('reconcile'),
        ]);
    }

    public function merchantTotal(Request $request, string $date): RedirectResponse
    {
        Gate::authorize('reconcile');
        $data = $request->validate(['merchant_total' => ['required', 'integer', 'min:0']], [], ['merchant_total' => 'total merchant']);
        $this->recon->setMerchantTotal($this->recon->day($date), (int) $data['merchant_total'], $request->user());

        return back()->with('status', 'Total merchant disimpan.');
    }

    public function updatePayment(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('reconcile');
        $data = $request->validate([
            'action' => ['required', Rule::in(['match', 'no_mutation', 'reset'])],
            'mutation_id' => ['required_if:action,match', 'nullable', 'integer', Rule::exists('bank_mutations', 'id')],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['mutation_id' => 'mutasi', 'note' => 'catatan']);

        match ($data['action']) {
            'match' => $this->recon->matchManually($payment, BankMutation::query()->findOrFail($data['mutation_id']), $request->user(), $data['note'] ?? null),
            'no_mutation' => $this->recon->markNoMutation($payment, $request->user(), $data['note'] ?? null),
            'reset' => $this->recon->resetPayment($payment, $request->user()),
            default => abort(422),
        };

        return back()->with('status', 'Status pembayaran '.$payment->transaction->number.' diperbarui.');
    }

    public function matchAll(Request $request, string $date): RedirectResponse
    {
        Gate::authorize('reconcile');
        $summary = $this->recon->autoMatchDate($date, $request->user());

        return back()->with('status', 'Pencocokan otomatis: '.$summary['matched'].' cocok, '
            .($summary['needs_review_payments'] + $summary['needs_review_mutations']).' perlu tinjauan.');
    }

    public function addUnidentified(Request $request, string $date): RedirectResponse
    {
        Gate::authorize('reconcile');
        $data = $request->validate([
            'amount' => ['required'],
            'time' => ['nullable', 'date_format:H:i'],
            'merchant_ref' => ['nullable', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:500'],
            'audit_log_id' => ['nullable', 'integer'],
        ], [], ['amount' => 'nominal']);
        $amount = Money::parse($data['amount']);
        abort_if($amount === null || $amount < 1, 422, 'Nominal tidak valid.');

        $this->recon->addUnidentified($this->recon->day($date), $amount, $data['time'] ?? null, $data['merchant_ref'] ?? null, $data['note'] ?? null, $data['audit_log_id'] ?? null, $request->user());

        return back()->with('status', 'Mutasi tanpa transaksi dicatat sebagai dana belum teridentifikasi.');
    }

    public function returnUnidentified(Request $request, BankMutation $mutation): RedirectResponse
    {
        Gate::authorize('reconcile');
        $data = $request->validate(['note' => ['required', 'string', 'max:500']], [], ['note' => 'catatan']);
        $this->recon->markUnidentifiedReturned($mutation, $request->user(), $data['note']);

        return back()->with('status', 'Dana ditandai sudah dikembalikan.');
    }

    public function close(Request $request, string $date): RedirectResponse
    {
        Gate::authorize('reconcile');
        $this->recon->close($this->recon->day($date), $request->user(), $request->input('note'));

        return back()->with('status', 'Tanggal '.wib_date($date).' ditutup.');
    }

    public function reopen(Request $request, string $date): RedirectResponse
    {
        Gate::authorize('reconcile');
        $this->recon->reopen($this->recon->day($date), $request->user());

        return back()->with('status', 'Tanggal '.wib_date($date).' dibuka lagi.');
    }

    public function closeEmpty(Request $request): RedirectResponse
    {
        Gate::authorize('reconcile');
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from', 'before_or_equal:today']]);
        $count = $this->recon->closeEmptyDays(Carbon::parse($data['from']), Carbon::parse($data['to']), $request->user());

        return back()->with('status', $count.' tanggal tanpa transaksi ditutup dengan total merchant Rp0.');
    }

    public function proposeUnfunded(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('propose-unfunded');
        $data = $request->validate(['amount' => ['required'], 'reason' => ['required', 'string', 'max:500']], [], ['amount' => 'nominal', 'reason' => 'alasan']);
        $this->recon->proposeUnfunded($transaction, (int) Money::parse($data['amount']), $data['reason'], $request->user());

        return back()->with('status', 'Usulan TANPA_DANA dikirim ke Dosen Pengawas.');
    }
}

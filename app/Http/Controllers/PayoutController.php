<?php

namespace App\Http\Controllers;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\PayoutAdjustment;
use App\Models\PayoutPeriod;
use App\Models\Supplier;
use App\Services\PayoutService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pencairan Jumat (SCR-20, FR-PCR-01..07, 12, 13).
 */
class PayoutController extends Controller
{
    public function __construct(private PayoutService $payouts) {}

    public function index(): View
    {
        Gate::authorize('view-finance');
        $periods = PayoutPeriod::query()->with('managerPayout')->withSum('supplierPayouts as supplier_total', 'net')->latest('ends_at')->paginate(20);
        $cutoff = $this->payouts->latestCutoff();

        return view('payouts.index', [
            'periods' => $periods,
            'running' => [
                'starts_at' => $cutoff,
                'ends_at' => $cutoff->copy()->addDays(7)->subSecond(),
            ],
        ]);
    }

    public function show(PayoutPeriod $period): View
    {
        Gate::authorize('view-finance');
        $period->load([
            'supplierPayouts.supplier.bankAccount',
            'supplierPayouts.lines',
            'supplierPayouts.corrections',
            'managerPayout.lines',
            'adjustments.supplier',
            'adjustments.creator',
            'submitter',
            'approver',
        ]);

        return view('payouts.show', [
            'period' => $period,
            'unclosed' => $this->payouts->unclosedDays($period),
            'conflict' => auth()->user()->isDosen() && $this->payouts->hasConflict($period, auth()->user()),
            'suppliers' => Supplier::query()->orderBy('name')->pluck('name', 'id'),
            'held' => $period->isDraft() ? $this->payouts->heldTransactionsCount($period) : null,
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        Gate::authorize('manage-payouts');
        $data = $request->validate(['date' => ['nullable', 'date', 'before_or_equal:now']]);
        $now = isset($data['date']) ? Carbon::parse($data['date'])->endOfDay()->min(now()) : now();

        $period = $this->payouts->generate($now, $request->user());

        return redirect()->route('payouts.show', $period)->with('status', "Draf {$period->code} siap ditinjau.");
    }

    public function recalculate(Request $request, PayoutPeriod $period): RedirectResponse
    {
        Gate::authorize('manage-payouts');
        $this->payouts->recalculate($period, $request->user());
        $negative = $this->payouts->negativeNetError($period);
        if ($negative !== null) {
            return back()->withErrors(['period' => $negative]);
        }

        return back()->with('status', 'Draf dihitung ulang. Penyesuaian manual tetap dipertahankan.');
    }

    public function addAdjustment(Request $request, PayoutPeriod $period): RedirectResponse
    {
        Gate::authorize('manage-payouts');
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'direction' => ['required', Rule::in(['plus', 'minus'])],
            'amount' => ['required'],
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['supplier_id' => 'supplier', 'amount' => 'nominal', 'reason' => 'alasan']);

        $amount = abs((int) Money::parse($data['amount']));
        $this->payouts->addAdjustment($period, Supplier::query()->findOrFail($data['supplier_id']), $data['direction'] === 'minus' ? -$amount : $amount, $data['reason'], $request->user());

        return back()->with('status', 'Penyesuaian ditambahkan dan draf dihitung ulang.');
    }

    public function removeAdjustment(Request $request, PayoutAdjustment $adjustment): RedirectResponse
    {
        Gate::authorize('manage-payouts');
        $this->payouts->removeAdjustment($adjustment, $request->user());

        return back()->with('status', 'Penyesuaian dihapus.');
    }

    public function submit(Request $request, PayoutPeriod $period): RedirectResponse
    {
        Gate::authorize('manage-payouts');
        $this->payouts->submit($period, $request->user());

        return back()->with('status', "Pencairan {$period->code} diajukan ke Dosen Pengawas.");
    }

    /**
     * Dosen menyetujui/menolak; catatan wajib jika Dosen juga penerima (FR-PCR-05, PRD 4.3).
     */
    public function decide(Request $request, PayoutPeriod $period): RedirectResponse
    {
        Gate::authorize('decide-payout', $period);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->payouts->decide($period, $request->user(), $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('status', $data['decision'] === 'approve' ? "Pencairan {$period->code} disetujui. Angka terkunci." : "Pencairan {$period->code} ditolak dan kembali ke draf.");
    }

    public function recordTransfer(Request $request, Payout $payout): RedirectResponse
    {
        Gate::authorize('manage-payouts');
        $data = $request->validate([
            'status' => ['required', Rule::in([PayoutStatus::Paid->value, PayoutStatus::Failed->value])],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
            'transfer_fee' => ['nullable'],
            'proof' => [Rule::requiredIf($request->input('status') === 'paid' && ! $payout->proof_path), 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['proof.required' => 'Unggah bukti transfer.'], ['paid_at' => 'tanggal transfer', 'transfer_fee' => 'biaya transfer']);

        if ($payout->net <= 0) {
            throw ValidationException::withMessages(['payout' => 'Penerima ini tidak punya nominal untuk ditransfer.']);
        }

        $this->payouts->recordTransfer($payout, $request->user(), [
            'status' => $data['status'],
            'paid_at' => $data['paid_at'],
            'transfer_fee' => (int) (Money::parse($data['transfer_fee'] ?? 0) ?? 0),
            'proof_path' => $request->hasFile('proof') ? $request->file('proof')->store('payout-proofs', 'local') : null,
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('status', 'Transfer untuk '.$payout->recipientName().' dicatat.');
    }

    public function requestBankCorrection(Request $request, Payout $payout): RedirectResponse
    {
        Gate::authorize('manage-payouts');
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:60'],
            'account_number' => ['required', 'string', 'max:40'],
            'account_holder' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['bank_name' => 'bank', 'account_number' => 'nomor rekening', 'account_holder' => 'atas nama', 'reason' => 'alasan']);

        $this->payouts->requestBankCorrection($payout, $request->user(), [
            'bank_name' => $data['bank_name'], 'account_number' => $data['account_number'], 'account_holder' => $data['account_holder'],
        ], $data['reason']);

        return back()->with('status', 'Koreksi rekening diajukan ke Dosen Pengawas.');
    }

    public function proof(Payout $payout): StreamedResponse
    {
        Gate::authorize('view-finance');
        abort_unless($payout->proof_path && Storage::disk('local')->exists($payout->proof_path), 404);

        return Storage::disk('local')->download($payout->proof_path, 'bukti-'.$payout->period->code.'-'.($payout->supplier->code ?? 'pengelola').'.'.pathinfo($payout->proof_path, PATHINFO_EXTENSION));
    }
}

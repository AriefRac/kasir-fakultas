<?php

namespace App\Http\Controllers;

use App\Enums\RefundStatus;
use App\Models\Refund;
use App\Models\Transaction;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Refund (SCR-16, SCR-18, FR-RFD-01..05).
 */
class RefundController extends Controller
{
    public function __construct(private RefundService $refunds) {}

    public function store(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('request-refund', $transaction);
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.qty' => ['nullable', 'integer', 'min:0'],
            'items.*.restock' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['reason' => 'alasan']);

        $refund = $this->refunds->request($transaction, $request->user(), $data['items'], $data['reason']);

        return back()->with('status', "Refund {$refund->code} senilai ".rupiah($refund->total).' diajukan dan menunggu persetujuan Dosen Pengawas.');
    }

    public function index(Request $request): View
    {
        Gate::authorize('view-finance');

        $refunds = Refund::query()
            ->with(['transaction', 'requester', 'decider'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('refunds.index', [
            'refunds' => $refunds,
            'counts' => Refund::query()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Refund $refund): View
    {
        Gate::authorize('view-finance');
        $refund->load(['transaction.cashier', 'items.transactionItem', 'requester', 'decider', 'payer']);

        return view('refunds.show', ['refund' => $refund]);
    }

    /**
     * Hanya Dosen Pengawas (FR-RFD-02). Admin tidak pernah lolos.
     */
    public function decide(Request $request, Refund $refund): RedirectResponse
    {
        Gate::authorize('decide-refund', $refund);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => [Rule::requiredIf($request->input('decision') === 'reject'), 'nullable', 'string', 'max:500'],
        ], ['note.required' => 'Tulis alasan penolakan.']);

        $this->refunds->decide($refund, $request->user(), $data['decision'] === 'approve', $data['note'] ?? null);

        return back()->with('status', $data['decision'] === 'approve' ? "Refund {$refund->code} disetujui. Admin akan mentransfer dana ke pembeli." : "Refund {$refund->code} ditolak.");
    }

    /**
     * Admin mencatat transfer manual + bukti (FR-RFD-04).
     */
    public function pay(Request $request, Refund $refund): RedirectResponse
    {
        Gate::authorize('pay-refund');
        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [], ['proof' => 'bukti transfer']);

        $path = $request->file('proof')->store('refund-proofs', 'local');
        $this->refunds->markPaid($refund, $request->user(), $path);

        return back()->with('status', "Transfer refund {$refund->code} dicatat.");
    }

    public function proof(Refund $refund): StreamedResponse
    {
        Gate::authorize('view-finance');
        abort_unless($refund->proof_path && Storage::disk('local')->exists($refund->proof_path), 404);

        return Storage::disk('local')->download($refund->proof_path, 'bukti-'.$refund->code.'.'.pathinfo($refund->proof_path, PATHINFO_EXTENSION));
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return RefundStatus::options();
    }
}

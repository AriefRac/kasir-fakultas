<?php

namespace App\Http\Controllers;

use App\Enums\OverpaymentStatus;
use App\Models\Overpayment;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Kelebihan bayar: utang ke pembeli yang ditransfer kembali oleh Admin (FR-POS-08, PLAN D3).
 */
class OverpaymentController extends Controller
{
    public function index(): View
    {
        Gate::authorize('view-finance');

        return view('overpayments.index', [
            'overpayments' => Overpayment::query()->with('transaction.cashier')->orderByRaw("case when status = 'open' then 0 else 1 end")->latest()->paginate(25),
        ]);
    }

    public function markReturned(Request $request, Overpayment $overpayment, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('reconcile');
        $data = $request->validate([
            'buyer_contact' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [], ['proof' => 'bukti transfer']);
        if ($overpayment->status !== OverpaymentStatus::Open) {
            throw ValidationException::withMessages(['overpayment' => 'Kelebihan bayar ini sudah dikembalikan.']);
        }

        $overpayment->fill([
            'status' => OverpaymentStatus::Returned,
            'buyer_contact' => $data['buyer_contact'] ?? $overpayment->buyer_contact,
            'note' => $data['note'] ?? null,
            'returned_by' => $request->user()->id,
            'returned_at' => now(),
            'proof_path' => $request->file('proof')->store('overpayment-proofs', 'local'),
        ])->save();
        $audit->log('overpayment.returned', $overpayment, ['status' => 'open'], ['status' => 'returned', 'excess_amount' => $overpayment->excess_amount]);

        return back()->with('status', 'Kelebihan bayar ditandai sudah dikembalikan.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\BankAccountCorrection;
use App\Models\SettingChangeRequest;
use App\Models\UnfundedClaim;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ApprovalInbox;
use App\Services\PayoutService;
use App\Services\ReconciliationService;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kotak persetujuan Dosen Pengawas (SCR-21). Refund, opname, dan pencairan diputuskan
 * di halaman detailnya masing-masing; sisanya langsung di sini.
 */
class ApprovalController extends Controller
{
    public function index(Request $request, ApprovalInbox $inbox): View
    {
        Gate::authorize('decide');
        $items = $inbox->all();
        $tab = $request->input('tab', collect($items)->filter(fn ($c) => $c->isNotEmpty())->keys()->first() ?? 'refund');

        return view('approvals.index', ['items' => $items, 'tab' => $tab]);
    }

    public function markup(Request $request, SettingChangeRequest $changeRequest, Settings $settings): RedirectResponse
    {
        Gate::authorize('decide');
        [$approve, $note] = $this->decision($request);
        $settings->decideChange($changeRequest, $request->user(), $approve, $note);

        return back()->with('status', $approve ? 'Markup baru berlaku mulai sekarang untuk penjualan berikutnya.' : 'Perubahan markup ditolak.');
    }

    public function unfunded(Request $request, UnfundedClaim $claim, ReconciliationService $recon): RedirectResponse
    {
        Gate::authorize('decide');
        [$approve, $note] = $this->decision($request);
        $recon->decideUnfunded($claim, $request->user(), $approve, $note);

        return back()->with('status', $approve ? 'TANPA_DANA disetujui. Supplier tetap dibayar; kerugian ditanggung pengelola.' : 'Usulan TANPA_DANA ditolak.');
    }

    public function dosen(Request $request, User $candidate, AccountService $accounts): RedirectResponse
    {
        Gate::authorize('approve-dosen', $candidate);
        [$approve, $note] = $this->decision($request);
        $accounts->decideDosen($candidate, $request->user(), $approve, $note);

        if ($approve) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Serah terima selesai. Akun Anda sekarang nonaktif.');
        }

        return back()->with('status', 'Akun Dosen baru ditolak.');
    }

    public function bankCorrection(Request $request, BankAccountCorrection $correction, PayoutService $payouts): RedirectResponse
    {
        Gate::authorize('decide');
        [$approve, $note] = $this->decision($request);
        $payouts->decideBankCorrection($correction, $request->user(), $approve, $note);

        return back()->with('status', $approve ? 'Rekening penerima diperbaiki.' : 'Koreksi rekening ditolak.');
    }

    /**
     * @return array{0: bool, 1: ?string}
     */
    private function decision(Request $request): array
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => [Rule::requiredIf($request->input('decision') === 'reject'), 'nullable', 'string', 'max:1000'],
        ], ['note.required' => 'Tulis alasan penolakan.']);

        return [$data['decision'] === 'approve', $data['note'] ?? null];
    }
}

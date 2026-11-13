<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Halaman awal sesuai role: Kasir ke POS, Dosen ke persetujuan, Admin ke dashboard.
     */
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        return match (true) {
            $user->isPortal() => redirect()->route('portal'),
            $user->isKasir() => redirect()->route('pos.index'),
            $user->isDosen() => redirect()->route('approvals.index'),
            default => redirect()->route('dashboard'),
        };
    }

    /**
     * Portal supplier/pemilik showcase belum tersedia di MVP (SCR-03, PLAN D17).
     */
    public function portal(Request $request): View|RedirectResponse
    {
        if (! $request->user()->isPortal()) {
            return redirect()->route('home');
        }

        return view('portal');
    }
}

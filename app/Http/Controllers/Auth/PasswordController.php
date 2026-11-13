<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Ganti password, wajib setelah reset oleh Admin (FR-AUTH-04).
 */
class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.password', ['forced' => $request->user()->must_change_password]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini salah.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ], [
            'current_password' => 'password saat ini',
            'password' => 'password baru',
        ]);

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $audit->log('user.password_changed', $user, null, null, $user);

        return redirect()->route('home')->with('status', 'Password berhasil diganti.');
    }
}

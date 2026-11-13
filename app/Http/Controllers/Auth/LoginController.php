<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login dengan username atau email (FR-AUTH-01). Tidak ada pemilihan role (FR-AUTH-02).
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], ['login' => 'username atau email']);

        $user = User::query()
            ->where('username', $data['login'])
            ->orWhere('email', $data['login'])
            ->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Username/email atau password salah.']);
        }
        if (! $user->canSignIn()) {
            throw ValidationException::withMessages([
                'login' => match (true) {
                    $user->isKasir() && $user->isExpired() => 'Masa aktif akun kasir sudah habis. Hubungi Admin.',
                    $user->status->value === 'pending_approval' => 'Akun ini masih menunggu persetujuan Dosen Pengawas.',
                    default => 'Akun ini tidak aktif. Hubungi Admin.',
                },
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

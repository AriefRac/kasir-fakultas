<?php

namespace App\Http\Controllers;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Kelola akun (SCR-02, FR-AUTH-03, 04).
 */
class UserController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function index(Request $request): View
    {
        Gate::authorize('manage-users');

        $users = User::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->string('q').'%')
                ->orWhere('username', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('role'), fn ($q) => $request->input('role') === 'portal'
                ? $q->where('account_type', AccountType::Portal)
                : $q->where('role', $request->input('role')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByRaw("case when status = 'pending_approval' then 0 when status = 'active' then 1 else 2 end")
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('users.index', ['users' => $users]);
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('users.form', ['user' => new User(['account_type' => AccountType::Operational, 'role' => Role::Kasir])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $this->validated($request);

        $user = $this->accounts->create($data, $request->user());
        $message = $user->status === UserStatus::PendingApproval
            ? 'Akun Dosen dibuat dan menunggu persetujuan Dosen Pengawas yang aktif. Setelah disetujui, Dosen lama otomatis nonaktif.'
            : 'Akun '.$user->username.' dibuat. Pengguna wajib mengganti password saat pertama masuk.';

        return redirect()->route('users.index')->with('status', $message);
    }

    public function edit(User $user): View
    {
        Gate::authorize('manage-users');

        return view('users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        $data = $this->validated($request, $user);
        unset($data['account_type'], $data['role'], $data['password']);

        $this->accounts->update($user, $data, $request->user());

        return redirect()->route('users.index')->with('status', 'Akun '.$user->username.' diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        $temporary = $this->accounts->resetPassword($user, $request->user());

        return back()->with('status', "Password {$user->username} direset. Password sementara: {$temporary} (berikan langsung ke pengguna; wajib diganti saat masuk).");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        $activate = $user->status !== UserStatus::Active;
        $this->accounts->setActive($user, $activate, $request->user());

        return back()->with('status', 'Akun '.$user->username.($activate ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    /**
     * Kasir wajib NIM & masa aktif; Dosen wajib NIDN/NIP (FR-AUTH-03, PRD 4.1).
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $accountType = $user?->account_type->value ?? $request->input('account_type', 'operational');
        $role = $user->role->value ?? $request->input('role');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash', 'max:60', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'account_type' => [$user ? 'nullable' : 'required', new Enum(AccountType::class)],
            'role' => [Rule::requiredIf(! $user && $accountType === 'operational'), 'nullable', new Enum(Role::class)],
            'identity_number' => [Rule::requiredIf(in_array($role, ['kasir', 'dosen'], true)), 'nullable', 'string', 'max:50'],
            'active_until' => [Rule::requiredIf($role === 'kasir'), 'nullable', 'date', $user ? 'nullable' : 'after_or_equal:today'],
            'password' => [$user ? 'nullable' : 'required', 'nullable', Password::min(8)],
        ], [
            'identity_number.required' => $role === 'dosen' ? 'NIDN/NIP wajib diisi untuk Dosen.' : 'NIM wajib diisi untuk kasir.',
            'active_until.required' => 'Masa aktif wajib diisi untuk kasir.',
        ], [
            'name' => 'nama', 'identity_number' => 'nomor identitas', 'active_until' => 'masa aktif',
        ]);

        if ($accountType === 'portal') {
            $data['role'] = null;
        }
        if ($role !== 'kasir') {
            $data['active_until'] = null;
        }

        return $data;
    }
}

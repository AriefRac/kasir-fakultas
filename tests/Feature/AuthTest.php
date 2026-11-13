<?php

use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\User;

it('logs in with username or email and rejects a wrong password', function () {
    $user = kasir(['username' => 'nadia', 'email' => 'nadia@kampus.test']);

    $this->post(route('login.store'), ['login' => 'nadia', 'password' => 'password'])->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
    $this->post(route('logout'));

    $this->post(route('login.store'), ['login' => 'nadia@kampus.test', 'password' => 'password'])->assertRedirect(route('home'));
    $this->post(route('logout'));

    $this->post(route('login.store'), ['login' => 'nadia', 'password' => 'salah'])->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('rejects inactive, pending and expired accounts', function () {
    kasir(['username' => 'off', 'status' => UserStatus::Inactive]);
    dosen(['username' => 'baru', 'status' => UserStatus::PendingApproval]);
    kasir(['username' => 'lama', 'active_until' => today()->subDay()]);

    foreach (['off', 'baru', 'lama'] as $username) {
        $this->post(route('login.store'), ['login' => $username, 'password' => 'password'])->assertSessionHasErrors('login');
    }
    $this->assertGuest();
});

it('logs out an expired cashier on the next request and the daily job deactivates it', function () {
    $user = kasir(['active_until' => today()]);
    $this->actingAs($user)->get(route('pos.index'))->assertOk();

    $this->travel(1)->days();
    $this->actingAs($user)->get(route('pos.index'))->assertRedirect(route('login'));

    $this->artisan('accounts:deactivate-expired')->assertSuccessful();
    expect($user->refresh()->status)->toBe(UserStatus::Inactive);
});

it('requires NIM and active period for cashiers and NIDN/NIP for dosen', function () {
    $this->actingAs(admin());

    $this->post(route('users.store'), ['name' => 'K', 'username' => 'k1', 'account_type' => 'operational', 'role' => 'kasir', 'password' => 'password123'])
        ->assertSessionHasErrors(['identity_number', 'active_until']);
    $this->post(route('users.store'), ['name' => 'D', 'username' => 'd1', 'account_type' => 'operational', 'role' => 'dosen', 'password' => 'password123'])
        ->assertSessionHasErrors(['identity_number']);
});

it('creates a new dosen as pending; approval by the active dosen hands over and deactivates the old one', function () {
    $old = dosen();
    $this->actingAs(admin())->post(route('users.store'), [
        'name' => 'Dosen Baru', 'username' => 'dosenbaru', 'account_type' => 'operational', 'role' => 'dosen',
        'identity_number' => '0099887766', 'password' => 'password123',
    ])->assertRedirect();

    $new = User::query()->where('username', 'dosenbaru')->firstOrFail();
    expect($new->status)->toBe(UserStatus::PendingApproval);

    $this->actingAs(admin())->post(route('approvals.dosen', $new), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($old)->post(route('approvals.dosen', $new), ['decision' => 'approve'])->assertRedirect(route('login'));

    expect($new->refresh()->status)->toBe(UserStatus::Active)
        ->and($old->refresh()->status)->toBe(UserStatus::Inactive);
});

it('forbids the admin from deactivating the active dosen directly', function () {
    $this->actingAs(admin())->post(route('users.toggle-status', dosen()))->assertForbidden();
});

it('forces a password change after an admin reset and records it', function () {
    $target = dosen();
    $this->actingAs(admin())->post(route('users.reset-password', $target))->assertRedirect();

    expect($target->refresh()->must_change_password)->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.password_reset')->where('auditable_id', $target->id)->exists())->toBeTrue();

    $this->actingAs($target)->get(route('approvals.index'))->assertRedirect(route('password.edit'));
});

it('blocks cashier and dosen from account management', function () {
    $this->actingAs(kasir())->get(route('users.index'))->assertForbidden();
    $this->actingAs(dosen())->get(route('users.index'))->assertForbidden();
});

it('shows coming soon to portal accounts and forbids operational routes', function () {
    $portal = User::factory()->portal()->create();

    $this->actingAs($portal)->get(route('home'))->assertRedirect(route('portal'));
    $this->actingAs($portal)->get(route('portal'))->assertOk()->assertSee('Portal segera hadir');
    $this->actingAs($portal)->get(route('transactions.index'))->assertForbidden();
    $this->actingAs($portal)->get(route('reports.index'))->assertForbidden();
});

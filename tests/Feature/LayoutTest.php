<?php

/**
 * Layout tanpa topbar: menu akun di sidebar, menu bawah HP, kartu HP.
 */
it('renders no topbar and puts the account menu in the sidebar', function () {
    $response = $this->actingAs(admin())->get(route('dashboard'))->assertOk();

    $response->assertDontSee('id="global-search"', false);
    $response->assertDontSee('aria-label="Bantuan"', false);
    $response->assertSee('data-sidebar-profile', false);
    $response->assertSeeInOrder(['data-sidebar-profile', route('password.edit'), route('logout')], false);
});

it('shows the role bottom nav in order', function (string $role, array $routes) {
    $user = $role();
    $response = $this->actingAs($user)->get(route($routes[0]))->assertOk();

    $response->assertSeeInOrder(['aria-label="Navigasi bawah"', ...array_map(fn ($r) => route($r), $routes), 'Lainnya'], false);
})->with([
    'admin' => ['admin', ['dashboard', 'transactions.index', 'stock.index', 'payouts.index']],
    'dosen' => ['dosen', ['approvals.index', 'dashboard', 'transactions.index', 'stock.index']],
    'kasir' => ['kasir', ['pos.index', 'transactions.index', 'stock.index', 'reports.index']],
]);

it('guards bottom nav links against leaving a dirty cart', function () {
    $html = $this->actingAs(kasir())->get(route('pos.index'))->getContent();
    $nav = str($html)->after('aria-label="Navigasi bawah"')->before('</nav>');

    expect(substr_count($nav, '$store.navGuard.intercept($event)'))->toBe(4);
});

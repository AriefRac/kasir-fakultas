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

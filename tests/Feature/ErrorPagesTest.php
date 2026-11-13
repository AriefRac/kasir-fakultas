<?php

it('renders the themed not found page in Indonesian', function () {
    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')
        ->assertSee('Kembali ke beranda');
});

it('renders the themed forbidden page when a role lacks access', function () {
    $this->actingAs(kasir())->get(route('dashboard'))
        ->assertForbidden()
        ->assertSee('Akses ditolak');
});

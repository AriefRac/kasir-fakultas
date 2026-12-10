<?php

/*
|--------------------------------------------------------------------------
| Menu sidebar per peran
|--------------------------------------------------------------------------
|
| Satu sumber untuk partials/sidebar. Tiap peran berisi grup (judul => item).
| Judul grup '' tampil tanpa label. Item:
|   label  teks menu
|   route  nama route tujuan
|   icon   nama ikon Lucide (tanpa awalan "lucide-")
|   active pola routeIs, dipisah "|"
|   badge  kunci penghitung di partials/sidebar (opsional)
|
*/

return [
    'admin' => [
        '' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'layout-dashboard', 'active' => 'dashboard'],
        ],
        'Operasional' => [
            ['label' => 'Kasir', 'route' => 'pos.index', 'icon' => 'shopping-cart', 'active' => 'pos.*'],
            ['label' => 'Transaksi', 'route' => 'transactions.index', 'icon' => 'receipt-text', 'active' => 'transactions.*'],
            ['label' => 'Rekap kasir', 'route' => 'cashier-recap', 'icon' => 'users-round', 'active' => 'cashier-recap'],
            ['label' => 'Stok', 'route' => 'stock.index', 'icon' => 'package', 'active' => 'stock.*'],
            ['label' => 'Rekonsiliasi QRIS', 'route' => 'recon.index', 'icon' => 'qr-code', 'active' => 'recon.*'],
        ],
        'Keuangan' => [
            ['label' => 'Pencairan Jumat', 'route' => 'payouts.index', 'icon' => 'calendar-days', 'active' => 'payouts.*'],
            ['label' => 'Kelebihan bayar', 'route' => 'overpayments.index', 'icon' => 'wallet', 'active' => 'overpayments.*'],
        ],
        'Master data' => [
            ['label' => 'Produk & penempatan', 'route' => 'products.index', 'icon' => 'tag', 'active' => 'products.*|placements.*'],
            ['label' => 'Supplier', 'route' => 'suppliers.index', 'icon' => 'store', 'active' => 'suppliers.*'],
            ['label' => 'Showcase', 'route' => 'showcases.index', 'icon' => 'map-pin', 'active' => 'showcases.*'],
        ],
        'Sistem' => [
            ['label' => 'Pengguna', 'route' => 'users.index', 'icon' => 'user-cog', 'active' => 'users.*'],
            ['label' => 'Laporan', 'route' => 'reports.index', 'icon' => 'chart-column', 'active' => 'reports.*'],
            ['label' => 'Audit log', 'route' => 'audit.index', 'icon' => 'history', 'active' => 'audit.*'],
            ['label' => 'Pengaturan', 'route' => 'settings.edit', 'icon' => 'sliders-horizontal', 'active' => 'settings.*'],
        ],
    ],

    'dosen' => [
        '' => [
            ['label' => 'Persetujuan', 'route' => 'approvals.index', 'icon' => 'inbox', 'active' => 'approvals.*', 'badge' => 'approvals'],
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'layout-dashboard', 'active' => 'dashboard'],
        ],
        'Pengawasan' => [
            ['label' => 'Rekap kasir', 'route' => 'cashier-recap', 'icon' => 'users-round', 'active' => 'cashier-recap'],
            ['label' => 'Transaksi', 'route' => 'transactions.index', 'icon' => 'receipt-text', 'active' => 'transactions.*'],
            ['label' => 'Stok', 'route' => 'stock.index', 'icon' => 'package', 'active' => 'stock.*'],
            ['label' => 'Rekonsiliasi QRIS', 'route' => 'recon.index', 'icon' => 'qr-code', 'active' => 'recon.*'],
            ['label' => 'Pencairan Jumat', 'route' => 'payouts.index', 'icon' => 'calendar-days', 'active' => 'payouts.*'],
        ],
        'Master data' => [
            ['label' => 'Produk & penempatan', 'route' => 'products.index', 'icon' => 'tag', 'active' => 'products.*|placements.*'],
            ['label' => 'Supplier', 'route' => 'suppliers.index', 'icon' => 'store', 'active' => 'suppliers.*'],
            ['label' => 'Showcase', 'route' => 'showcases.index', 'icon' => 'map-pin', 'active' => 'showcases.*'],
        ],
        'Sistem' => [
            ['label' => 'Laporan', 'route' => 'reports.index', 'icon' => 'chart-column', 'active' => 'reports.*'],
            ['label' => 'Audit log', 'route' => 'audit.index', 'icon' => 'history', 'active' => 'audit.*'],
            ['label' => 'Pengaturan', 'route' => 'settings.edit', 'icon' => 'sliders-horizontal', 'active' => 'settings.*'],
        ],
    ],

    'kasir' => [
        '' => [
            ['label' => 'Kasir', 'route' => 'pos.index', 'icon' => 'shopping-cart', 'active' => 'pos.*'],
            ['label' => 'Riwayat transaksi', 'route' => 'transactions.index', 'icon' => 'receipt-text', 'active' => 'transactions.*'],
            ['label' => 'Stok', 'route' => 'stock.index', 'icon' => 'package', 'active' => 'stock.*'],
            ['label' => 'Laporan', 'route' => 'reports.index', 'icon' => 'chart-column', 'active' => 'reports.*'],
        ],
    ],

    /*
    | Menu bawah HP (partials/bottom-nav): 4 item per peran, item kelima "Lainnya"
    | membuka laci sidebar. Format item sama dengan sidebar.
    */
    'mobile' => [
        'admin' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'layout-dashboard', 'active' => 'dashboard'],
            ['label' => 'Transaksi', 'route' => 'transactions.index', 'icon' => 'receipt-text', 'active' => 'transactions.*'],
            ['label' => 'Stok', 'route' => 'stock.index', 'icon' => 'package', 'active' => 'stock.*'],
            ['label' => 'Pencairan', 'route' => 'payouts.index', 'icon' => 'calendar-days', 'active' => 'payouts.*'],
        ],
        'dosen' => [
            ['label' => 'Persetujuan', 'route' => 'approvals.index', 'icon' => 'inbox', 'active' => 'approvals.*', 'badge' => 'approvals'],
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'layout-dashboard', 'active' => 'dashboard'],
            ['label' => 'Transaksi', 'route' => 'transactions.index', 'icon' => 'receipt-text', 'active' => 'transactions.*'],
            ['label' => 'Stok', 'route' => 'stock.index', 'icon' => 'package', 'active' => 'stock.*'],
        ],
        'kasir' => [
            ['label' => 'Kasir', 'route' => 'pos.index', 'icon' => 'shopping-cart', 'active' => 'pos.*'],
            ['label' => 'Riwayat', 'route' => 'transactions.index', 'icon' => 'receipt-text', 'active' => 'transactions.*'],
            ['label' => 'Stok', 'route' => 'stock.index', 'icon' => 'package', 'active' => 'stock.*'],
            ['label' => 'Laporan', 'route' => 'reports.index', 'icon' => 'chart-column', 'active' => 'reports.*'],
        ],
    ],
];

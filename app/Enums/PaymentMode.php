<?php

namespace App\Enums;

/**
 * Tombol konfirmasi di layar bayar POS (FR-POS-08, design §4.2, TD-5).
 */
enum PaymentMode: string
{
    /** Nominal Pas: jumlah pembayaran sama dengan total. */
    case Exact = 'exact';

    /** Nominal Kelebihan: nominal masuk lebih besar dari total, selisihnya jadi utang ke pembeli. */
    case Overpaid = 'overpaid';
}

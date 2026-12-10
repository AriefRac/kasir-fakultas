<?php

use App\Support\AuditChanges;

it('pairs before and after values per field with readable labels', function () {
    $rows = AuditChanges::rows(['status' => 'open'], ['status' => 'returned', 'excess_amount' => 72000]);

    expect($rows)->toBe([
        ['label' => 'Status', 'before' => 'open', 'after' => 'returned'],
        ['label' => 'Kelebihan bayar', 'before' => null, 'after' => 'Rp72.000'],
    ]);
});

it('formats booleans, nulls, timestamps and unknown keys', function () {
    $rows = AuditChanges::rows(null, [
        'automatic' => true,
        'merchant_ref' => null,
        'from' => '2026-11-26 23:50:00',
        'needs_review_payments' => 0,
        'some_new_field' => 'x',
    ]);

    expect(array_column($rows, 'after', 'label'))->toBe([
        'Otomatis' => 'Ya',
        'Ref. merchant' => '–',
        'Dari' => '26 Nov 2026, 23.50',
        'Pembayaran perlu dicek' => '0',
        'Some new field' => 'x',
    ]);
});

it('summarises nested lists instead of dumping json', function () {
    $rows = AuditChanges::rows(null, ['lines' => [['qty' => 1], ['qty' => 2]], 'summary' => ['balanced' => true]]);

    expect(array_column($rows, 'after', 'label'))->toBe([
        'Baris barang' => '2 item',
        'Ringkasan' => 'Seimbang: Ya',
    ]);
});

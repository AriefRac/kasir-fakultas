<?php

namespace App\Support;

/**
 * Mengubah payload JSON audit log (before/after) menjadi baris yang terbaca manusia:
 * label bahasa Indonesia + nilai terformat (rupiah, Ya/Tidak, tanggal WIB, ringkasan list).
 */
class AuditChanges
{
    /** @var array<string, string> */
    private const LABELS = [
        'active_until' => 'Aktif sampai',
        'amount' => 'Nominal',
        'automatic' => 'Otomatis',
        'balanced' => 'Seimbang',
        'cancellation_log' => 'Log pembatalan',
        'code' => 'Kode',
        'cold_fee' => 'Biaya dingin',
        'commission_bp' => 'Komisi (bp)',
        'counts' => 'Jumlah',
        'date' => 'Tanggal',
        'excess_amount' => 'Kelebihan bayar',
        'from' => 'Dari',
        'key' => 'Pengaturan',
        'lines' => 'Baris barang',
        'matched' => 'Cocok',
        'merchant_ref' => 'Ref. merchant',
        'merchant_total' => 'Total merchant',
        'mode' => 'Mode',
        'mutation_amount' => 'Nominal mutasi',
        'mutation_id' => 'ID mutasi',
        'needs_review_mutations' => 'Mutasi perlu dicek',
        'needs_review_payments' => 'Pembayaran perlu dicek',
        'note' => 'Catatan',
        'number' => 'Nomor',
        'overpayment' => 'Kelebihan bayar',
        'payments' => 'Pembayaran',
        'placement' => 'Penempatan',
        'product' => 'Produk',
        'qty' => 'Jumlah',
        'reason' => 'Alasan',
        'role' => 'Peran',
        'showcase' => 'Showcase',
        'showcase_id' => 'ID showcase',
        'status' => 'Status',
        'summary' => 'Ringkasan',
        'supplier' => 'Supplier',
        'to' => 'Sampai',
        'tolerance_seconds' => 'Toleransi (detik)',
        'total' => 'Total',
        'transaction' => 'Transaksi',
        'username' => 'Username',
        'value' => 'Nilai',
    ];

    /** Kunci yang nilainya nominal rupiah. */
    private const MONEY_KEYS = ['amount', 'cold_fee', 'excess_amount', 'merchant_total', 'mutation_amount', 'overpayment', 'total', 'net', 'price'];

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @return list<array{label: string, before: ?string, after: ?string}>
     */
    public static function rows(?array $before, ?array $after): array
    {
        $before ??= [];
        $after ??= [];
        $keys = array_unique([...array_keys($before), ...array_keys($after)]);

        return array_values(array_map(fn (string|int $key): array => [
            'label' => self::label((string) $key),
            'before' => array_key_exists($key, $before) ? self::format((string) $key, $before[$key]) : null,
            'after' => array_key_exists($key, $after) ? self::format((string) $key, $after[$key]) : null,
        ], $keys));
    }

    public static function label(string $key): string
    {
        return self::LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    public static function format(string $key, mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '–',
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            is_int($value) && in_array($key, self::MONEY_KEYS, true) => rupiah($value),
            is_array($value) => self::summarise($value),
            is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}/', $value) === 1 => wib_datetime($value),
            is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 => wib_date($value),
            default => (string) $value,
        };
    }

    /**
     * @param  array<mixed>  $value
     */
    private static function summarise(array $value): string
    {
        if ($value === []) {
            return '–';
        }

        if (array_is_list($value)) {
            return count($value).' item';
        }

        return collect($value)
            ->map(fn (mixed $item, string|int $key): string => self::label((string) $key).': '.(is_array($item) ? self::summarise($item) : self::format((string) $key, $item)))
            ->implode(', ');
    }
}

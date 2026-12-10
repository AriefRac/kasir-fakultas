<?php

namespace App\Services;

use App\Enums\MutationStatus;
use App\Models\BankMutation;
use App\Models\ReconImport;
use App\Models\User;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membaca CSV riwayat transaksi GoPay Merchant menjadi `bank_mutations` (FR-REK-02, design §8.1, TD-1).
 *
 * Nama kolom tidak di-hardcode: tiap unggahan membawa pemetaan kolom, dan pemetaan terakhir
 * disimpan di pengaturan `csv_column_mapping` sebagai isian awal. Format ekspor GoPay asli belum
 * diketahui (design §14 Q1); saat contoh asli tersedia cukup ubah pemetaannya di form impor.
 *
 * Tidak berisi logika pencocokan: semua mutasi baru disimpan `unidentified`.
 */
class CsvMutationImporter
{
    /** Zona waktu kolom waktu di CSV (WIB). */
    public const TIMEZONE = 'Asia/Jakarta';

    /** Kolom pemetaan yang wajib menunjuk ke header file. */
    public const REQUIRED_COLUMNS = ['occurred_at', 'amount', 'status'];

    /** Kolom pemetaan opsional (boleh kosong). */
    public const OPTIONAL_COLUMNS = ['merchant_ref', 'mdr_fee'];

    /**
     * Isian awal form bila belum pernah impor (contoh design §7.3; bukan format asli yang terverifikasi).
     *
     * @var array{occurred_at: string, amount: string, status: string, success_value: string, merchant_ref: string, mdr_fee: string, datetime_format: string}
     */
    public const DEFAULT_MAPPING = [
        'occurred_at' => 'Waktu Transaksi',
        'amount' => 'Nominal',
        'status' => 'Status',
        'success_value' => 'Berhasil',
        'merchant_ref' => 'ID Transaksi',
        'mdr_fee' => '',
        'datetime_format' => 'd/m/Y H:i:s',
    ];

    public function __construct(private AuditLogger $audit, private Settings $settings) {}

    /**
     * Pemetaan untuk isian awal form: pemetaan terakhir yang tersimpan, atau bawaan.
     *
     * @return array<string, string>
     */
    public function currentMapping(): array
    {
        $stored = $this->settings->get('csv_column_mapping');

        return $this->normalizeMapping(is_array($stored) ? $stored : self::DEFAULT_MAPPING);
    }

    /**
     * @param  array<string, mixed>  $mapping
     */
    public function import(UploadedFile $file, array $mapping, User $admin): ReconImport
    {
        $mapping = $this->normalizeMapping($mapping);
        $records = $this->readRecords((string) $file->getRealPath());
        $header = array_shift($records) ?? [];
        $columns = $this->resolveColumns($header, $mapping);

        $parsed = $this->parseRecords($records, $header, $columns, $mapping);
        $rows = $parsed['rows'];
        $existing = BankMutation::query()->whereIn('row_hash', array_column($rows, 'row_hash'))->pluck('row_hash')->flip();

        $new = [];
        $duplicates = 0;
        foreach ($rows as $row) {
            if ($existing->has($row['row_hash']) || isset($new[$row['row_hash']])) {
                $duplicates++;

                continue;
            }
            $new[$row['row_hash']] = $row;
        }

        $dates = array_map(fn (array $row): string => $row['occurred_at']->toDateString(), $rows);
        $path = (string) $file->store('recon-imports', 'local');

        return DB::transaction(function () use ($file, $path, $mapping, $parsed, $rows, $new, $duplicates, $dates, $admin): ReconImport {
            $import = ReconImport::query()->create([
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'file_path' => $path,
                'mapping' => $mapping,
                'date_from' => $dates === [] ? null : min($dates),
                'date_to' => $dates === [] ? null : max($dates),
                'rows_total' => count($rows) + count($parsed['skipped']),
                'rows_new' => count($new),
                'rows_duplicate' => $duplicates,
                'rows_skipped' => count($parsed['skipped']),
                'skip_reasons' => $parsed['skipped'] === [] ? null : $parsed['skipped'],
                'unidentified_count' => count($new),
                'imported_by' => $admin->id,
            ]);

            foreach ($new as $row) {
                BankMutation::query()->create([
                    'recon_import_id' => $import->id,
                    'source' => BankMutation::SOURCE_CSV,
                    'row_hash' => $row['row_hash'],
                    'date' => $row['occurred_at']->toDateString(),
                    'occurred_at' => $row['occurred_at'],
                    'amount' => $row['amount'],
                    'mdr_fee' => $row['mdr_fee'],
                    'merchant_ref' => $row['merchant_ref'],
                    'raw_data' => $row['raw'],
                    'status' => MutationStatus::Unidentified,
                    'created_by' => $admin->id,
                ]);
            }

            $this->settings->update(['csv_column_mapping' => $mapping], $admin);
            $this->audit->log('recon.imported', $import, null, [
                'file' => $import->original_name,
                'date_from' => $import->date_from?->toDateString(),
                'date_to' => $import->date_to?->toDateString(),
                'rows_total' => $import->rows_total,
                'rows_new' => $import->rows_new,
                'rows_duplicate' => $import->rows_duplicate,
                'rows_skipped' => $import->rows_skipped,
            ], $admin);

            return $import;
        });
    }

    /**
     * @param  array<string, mixed>  $mapping
     * @return array<string, string>
     */
    private function normalizeMapping(array $mapping): array
    {
        $normalized = [];
        foreach (array_keys(self::DEFAULT_MAPPING) as $key) {
            $normalized[$key] = trim((string) ($mapping[$key] ?? ''));
        }

        return $normalized;
    }

    /**
     * Baca semua record CSV. Pemisah (`,`, `;`, tab) dideteksi dari baris header.
     *
     * @return list<list<string>>
     */
    private function readRecords(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'File tidak dapat dibaca.']);
        }

        $firstLine = (string) fgets($handle);
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine) ?? $firstLine;
        $delimiter = collect([',', ';', "\t"])->sortByDesc(fn (string $d): int => substr_count($firstLine, $d))->first();
        rewind($handle);

        $records = [];
        while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            if ($cells === [null]) {
                continue;
            }
            $records[] = array_map(fn ($cell): string => $this->toUtf8((string) $cell), $cells);
        }
        fclose($handle);

        if ($records !== []) {
            $records[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $records[0][0]) ?? $records[0][0];
        }

        return $records;
    }

    private function toUtf8(string $value): string
    {
        return mb_check_encoding($value, 'UTF-8') ? $value : mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }

    /**
     * Cari indeks kolom untuk tiap pemetaan. Pemetaan yang tidak ada di header membatalkan impor (422).
     *
     * @param  list<string>  $header
     * @param  array<string, string>  $mapping
     * @return array<string, int|null>
     */
    private function resolveColumns(array $header, array $mapping): array
    {
        $header = array_map(fn (string $name): string => mb_strtolower(trim($name)), $header);
        $columns = [];
        $errors = [];
        foreach ([...self::REQUIRED_COLUMNS, ...self::OPTIONAL_COLUMNS] as $key) {
            if ($mapping[$key] === '') {
                $columns[$key] = null;

                continue;
            }
            $index = array_search(mb_strtolower($mapping[$key]), $header, true);
            if ($index === false) {
                $errors['mapping.'.$key] = 'Kolom "'.$mapping[$key].'" tidak ada di baris judul file.';

                continue;
            }
            $columns[$key] = (int) $index;
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $columns;
    }

    /**
     * @param  list<list<string>>  $records
     * @param  list<string>  $header
     * @param  array<string, int|null>  $columns
     * @param  array<string, string>  $mapping
     * @return array{rows: list<array{occurred_at: Carbon, amount: int, mdr_fee: ?int, merchant_ref: ?string, raw: array<string, string>, row_hash: string}>, skipped: list<array{line: int, reason: string}>}
     */
    private function parseRecords(array $records, array $header, array $columns, array $mapping): array
    {
        $rows = [];
        $skipped = [];
        foreach ($records as $index => $cells) {
            $line = $index + 2;
            $cell = fn (string $key): string => $columns[$key] === null ? '' : trim($cells[$columns[$key]] ?? '');

            $status = $cell('status');
            if (mb_strtolower($status) !== mb_strtolower($mapping['success_value'])) {
                $skipped[] = ['line' => $line, 'reason' => 'Status "'.$status.'" bukan "'.$mapping['success_value'].'".'];

                continue;
            }

            $occurredAt = $this->parseTime($cell('occurred_at'), $mapping['datetime_format']);
            if ($occurredAt === null) {
                $skipped[] = ['line' => $line, 'reason' => 'Waktu "'.$cell('occurred_at').'" tidak sesuai format '.$mapping['datetime_format'].'.'];

                continue;
            }

            $amount = $this->parseRupiah($cell('amount'));
            if ($amount === null || $amount < 1) {
                $skipped[] = ['line' => $line, 'reason' => 'Nominal "'.$cell('amount').'" tidak valid.'];

                continue;
            }

            $mdrFee = null;
            if ($cell('mdr_fee') !== '') {
                $mdrFee = $this->parseRupiah($cell('mdr_fee'));
                if ($mdrFee === null || $mdrFee < 0) {
                    $skipped[] = ['line' => $line, 'reason' => 'Biaya MDR "'.$cell('mdr_fee').'" tidak valid.'];

                    continue;
                }
            }

            $merchantRef = $cell('merchant_ref') === '' ? null : mb_substr($cell('merchant_ref'), 0, 64);
            $trimmed = array_map('trim', $cells);
            $raw = [];
            foreach ($header as $position => $name) {
                $raw[trim($name) === '' ? 'kolom_'.($position + 1) : trim($name)] = $trimmed[$position] ?? '';
            }

            $rows[] = [
                'occurred_at' => $occurredAt,
                'amount' => $amount,
                'mdr_fee' => $mdrFee,
                'merchant_ref' => $merchantRef,
                'raw' => $raw,
                'row_hash' => hash('sha256', implode('|', [$occurredAt->toIso8601String(), $amount, $merchantRef ?? '', implode("\x1F", $trimmed)])),
            ];
        }

        return ['rows' => $rows, 'skipped' => $skipped];
    }

    /**
     * Waktu WIB sesuai format pemetaan. Tanggal yang "meluap" (31/13) ditolak lewat cek bolak-balik.
     */
    private function parseTime(string $value, string $format): ?Carbon
    {
        if ($value === '' || $format === '') {
            return null;
        }
        try {
            $time = Carbon::createFromFormat('!'.$format, $value, self::TIMEZONE);
        } catch (InvalidFormatException) {
            return null;
        }

        return $time instanceof Carbon && $time->format($format) === $value ? $time : null;
    }

    /**
     * "15000", "15.000", "Rp 15.000", "15000.00", "15.000,00" → 15000. Sen selain 00 ditolak (uang = rupiah bulat).
     */
    private function parseRupiah(string $value): ?int
    {
        $value = preg_replace('/^rp\.?|\s|\x{00A0}/iu', '', $value) ?? '';
        if (preg_match('/^(.+)[.,](\d{1,2})$/', $value, $match) === 1) {
            if ((int) $match[2] !== 0) {
                return null;
            }
            $value = $match[1];
        }
        $digits = str_replace(['.', ','], '', $value);

        return $digits !== '' && ctype_digit($digits) ? (int) $digits : null;
    }
}

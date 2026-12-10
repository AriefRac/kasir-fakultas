<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PayoutPeriod;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportService;
use App\Services\Settings;
use App\Support\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan (SCR-22, FR-LAP-01..04). Kasir hanya LAP-01 miliknya.
 */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports, private Settings $settings) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        /** @var array<string, string> $actionLabels Dibaca sebagai array utuh: kunci aksi memakai titik (mis. `recon.imported`), sehingga notasi titik config() tidak bisa dipakai. */
        $actionLabels = config('audit.actions', []);
        $catalog = collect(ReportService::CATALOG)->filter(fn ($def, $code) => Gate::allows('view-report', $code));

        return view('reports.index', [
            'catalog' => $catalog,
            'periods' => $user->isKasir() ? collect() : PayoutPeriod::query()->latest('ends_at')->limit(30)->pluck('code', 'id'),
            'suppliers' => $user->isKasir() ? collect() : Supplier::query()->orderBy('name')->pluck('name', 'id'),
            'cashiers' => $user->isKasir() ? collect() : User::query()->whereIn('role', ['kasir', 'admin'])->orderBy('name')->pluck('name', 'id'),
            'actions' => $user->isKasir() ? collect() : AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action')->mapWithKeys(fn ($a) => [$a => $actionLabels[$a] ?? $a]),
        ]);
    }

    public function download(Request $request, string $code): Response
    {
        abort_unless(array_key_exists($code, ReportService::CATALOG), 404);
        Gate::authorize('view-report', $code);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'cashier' => ['nullable', 'integer'],
            'period' => ['nullable', 'integer'],
            'supplier' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:80'],
            'format' => ['nullable', 'in:pdf,csv'],
        ]);
        $format = ($filters['format'] ?? 'pdf');
        if (! empty(ReportService::CATALOG[$code]['csvOnly'])) {
            $format = 'csv';
        }

        $report = $this->reports->build($code, $filters, $request->user());

        return $format === 'csv' ? $this->csv($report) : PdfRenderer::download('pdf.report', ['title' => $report['title'], 'report' => $report, 'draft' => $report['draft'], 'meta' => $report['meta']], $this->reports->filename($report, 'pdf'), $report['orientation'], $report['paper']);
    }

    /**
     * CSV UTF-8 dengan BOM, pemisah dari pengaturan, satu baris per data rinci (PRD 7.3).
     *
     * @param  array<string, mixed>  $report
     */
    private function csv(array $report): StreamedResponse
    {
        $separator = (string) $this->settings->get('csv_separator') ?: ';';

        return response()->streamDownload(function () use ($report, $separator): void {
            echo "\xEF\xBB\xBF";
            echo $this->csvLine(array_map(fn ($c) => $c[0], $report['columns']), $separator);
            foreach ($report['rows'] as $row) {
                $line = [];
                foreach ($report['columns'] as $key => [$label, $type]) {
                    $line[] = ReportService::csvValue($row[$key] ?? null, $type);
                }
                echo $this->csvLine($line, $separator);
            }
        }, $this->reports->filename($report, 'csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Satu baris CSV; nilai hanya dikutip jika berisi pemisah, tanda kutip, atau baris baru.
     *
     * @param  list<string>  $values
     */
    private function csvLine(array $values, string $separator): string
    {
        return implode($separator, array_map(function (string $value) use ($separator): string {
            if (str_contains($value, $separator) || str_contains($value, '"') || str_contains($value, "\n") || str_contains($value, "\r")) {
                return '"'.str_replace('"', '""', $value).'"';
            }

            return $value;
        }, $values))."\r\n";
    }
}

<?php

namespace App\Support;

use App\Services\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF dari template HTML (PRD 7.2): kop dari pengaturan, A4, "Hal. x dari y" di footer.
 */
final class PdfRenderer
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function download(string $view, array $data, string $filename, string $orientation = 'portrait', string $paper = 'a4'): Response
    {
        $settings = app(Settings::class);
        $logo = null;
        $logoPath = $settings->get('report_logo_path');
        if (is_string($logoPath) && $logoPath !== '' && Storage::disk('local')->exists($logoPath)) {
            $mime = Storage::disk('local')->mimeType($logoPath) ?: 'image/png';
            $logo = 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('local')->get($logoPath));
        }

        $pdf = Pdf::loadView($view, array_merge([
            'pdfCss' => (string) file_get_contents(resource_path('pdf/report.css')),
            'kop' => [
                'unit' => (string) $settings->get('report_unit_name'),
                'address' => (string) $settings->get('report_address'),
                'signer' => (string) $settings->get('report_signer_name'),
                'logo' => $logo,
            ],
            'printedAt' => now(),
            'printedBy' => auth()->user()->name ?? 'Sistem',
        ], $data))->setPaper($paper, $orientation);

        $pdf->render();
        $canvas = $pdf->getDomPDF()->getCanvas();
        $font = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 110, $canvas->get_height() - 28, 'Hal. {PAGE_NUM} dari {PAGE_COUNT}', $font, 8, [0.41, 0.38, 0.47]);

        return $pdf->download($filename);
    }
}

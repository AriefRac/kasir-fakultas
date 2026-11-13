<?php

use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\File;

it('keeps audit log append only', function () {
    $log = app(AuditLogger::class)->log('setting.updated', null, ['a' => 1], ['a' => 2]);

    expect(fn () => $log->update(['action' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class)
        ->and(AuditLog::query()->count())->toBe(1);
});

it('uses only design tokens in views: no hex colors and no default Tailwind palette', function () {
    $palette = 'slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose';
    $offenders = [];

    foreach (File::allFiles(resource_path('views')) as $file) {
        $content = $file->getContents();
        if (preg_match('/#[0-9a-fA-F]{3,8}\b(?![\w-])/', $content, $m) && ! str_contains($m[0], '#terminal')) {
            $offenders[] = $file->getRelativePathname().': '.$m[0];
        }
        if (preg_match('/\b(?:bg|text|border|ring|outline|fill|stroke|from|to|via|divide|accent)-(?:'.$palette.')-\d{2,3}\b/', $content, $m)) {
            $offenders[] = $file->getRelativePathname().': '.$m[0];
        }
    }

    expect($offenders)->toBe([]);
});

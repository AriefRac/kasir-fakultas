@props(['title' => 'Masuk'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Inkubasi FST</title>
    <link rel="preload" href="/fonts/plus-jakarta-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface p-0 font-sans text-ink sm:p-3">
    <div class="flex min-h-screen flex-col items-center justify-center bg-page px-4 py-10 sm:min-h-[calc(100vh-1.5rem)] sm:rounded-shell">
        <div class="mb-6 flex items-center gap-3">
            <span class="flex size-11 items-center justify-center rounded-[14px] bg-linear-to-br from-brand-400 to-brand-600 text-white shadow-soft">
                <x-icon name="store" class="size-6" />
            </span>
            <span class="text-[22px] font-extrabold tracking-[-0.01em]">Inkubasi FST</span>
        </div>
        <main class="w-full max-w-[440px]">
            {{ $slot }}
        </main>
    </div>
</body>
</html>

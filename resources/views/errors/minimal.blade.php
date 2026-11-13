{{-- Tata letak semua halaman galat (menimpa errors::minimal bawaan Laravel). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Inkubasi FST</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-surface p-0 font-sans text-ink sm:p-3">
    <main class="flex min-h-screen flex-col items-center justify-center bg-page px-4 py-10 text-center sm:min-h-[calc(100vh-1.5rem)] sm:rounded-shell">
        <div class="w-full max-w-md rounded-login bg-surface p-8 shadow-soft sm:p-10">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-primary-soft text-primary">
                <x-icon :name="trim($__env->yieldContent('icon')) ?: 'circle-alert'" class="size-7" />
            </span>
            <p class="mt-5 text-[56px] leading-none font-bold tracking-[-0.03em] text-primary">@yield('code')</p>
            <h1 class="mt-3 text-[22px] font-bold tracking-[-0.01em]">@yield('title')</h1>
            <p class="mt-2 text-[15px] text-ink-2">@yield('message')</p>
            <a href="{{ url('/') }}" class="mt-8 inline-flex h-11 items-center gap-2 rounded-control bg-primary px-5 text-[15px] font-semibold text-white shadow-soft hover:bg-primary-hover">
                <x-icon name="house" class="size-[18px]" /> Kembali ke beranda
            </a>
        </div>
        <p class="mt-6 text-caption text-ink-3">Inkubasi FST · Kasir titip jual Fakultas Sains dan Teknologi</p>
    </main>
</body>
</html>

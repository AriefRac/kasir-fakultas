<x-layouts.guest title="Portal">
    <div class="rounded-login bg-surface p-6 text-center shadow-soft sm:p-10">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-page text-ink-2">
            <x-icon name="globe" class="size-6" />
        </span>
        <h1 class="mt-4 text-[24px] font-bold tracking-[-0.02em]">Portal segera hadir</h1>
        <p class="mt-2 text-[15px] text-ink-2">Portal supplier dan pemilik showcase belum tersedia. Untuk sementara, slip pencairan dikirim oleh Admin dalam bentuk PDF.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-8">
            @csrf
            <x-button variant="secondary" icon="log-out">Keluar</x-button>
        </form>
    </div>
</x-layouts.guest>

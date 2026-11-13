<x-layouts.guest title="Portal">
    <div class="rounded-login border border-line bg-surface p-8 text-center sm:p-10">
        <div class="font-display text-[28px] font-extrabold tracking-[0.01em] text-sidebar uppercase">Inkubasi FST</div>
        <span class="mx-auto mt-8 flex size-12 items-center justify-center rounded-[12px] bg-neutral-soft text-ink-2">
            <x-lucide-globe class="size-6" aria-hidden="true" />
        </span>
        <h1 class="mt-4 text-[24px] font-extrabold">Portal segera hadir</h1>
        <p class="mt-2 text-ink-2">Portal supplier dan pemilik showcase belum tersedia. Untuk sementara, slip pencairan dikirim oleh Admin dalam bentuk PDF.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-8">
            @csrf
            <x-button variant="secondary" icon="log-out">Keluar</x-button>
        </form>
    </div>
</x-layouts.guest>

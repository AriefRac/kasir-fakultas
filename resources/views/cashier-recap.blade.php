<x-layouts.app title="Rekap kasir">
    <x-page-header title="Rekap kasir" subtitle="Jumlah transaksi dan total QRIS LUNAS per kasir. Tidak ada shift; pencocokan total lewat rekonsiliasi harian." />

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-input name="from" type="date" label="Dari" :value="$from->toDateString()" class="w-44" />
        <x-input name="to" type="date" label="Sampai" :value="$to->toDateString()" class="w-44" />
        <x-select name="cashier" label="Kasir" :options="$cashiers" :value="request('cashier')" placeholder="Semua" class="w-56" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    {{-- HP: daftar kartu --}}
    <ul data-mobile-list class="space-y-3 md:hidden" aria-label="Rekap per kasir">
        @forelse ($rows as $row)
            @php $user = $users->get($row->cashier_id); @endphp
            <li class="rounded-card bg-surface p-4 shadow-soft">
                <div class="flex items-start justify-between gap-3">
                    <p class="min-w-0 font-bold">{{ $user?->name }} @if ($user)<x-role-chip :user="$user" class="ml-1" />@endif</p>
                    <p class="shrink-0 text-right"><span class="block text-[16px] font-bold">{{ rupiah($row->amount) }}</span><span class="text-caption text-ink-3">{{ $row->trx }} transaksi</span></p>
                </div>
                <p class="mt-1 text-caption text-ink-3">{{ wib_datetime($row->first_at) }} – {{ wib_time($row->last_at) }}</p>
                @if ($row->by_admin || $row->self_supplied)
                    <div class="mt-2 flex flex-wrap gap-2">
                        @if ($row->by_admin)<x-chip tone="warning" icon="shield">{{ $row->by_admin }} dilayani Admin</x-chip>@endif
                        @if ($row->self_supplied)<x-chip tone="warning">{{ $row->self_supplied }} barang sendiri</x-chip>@endif
                    </div>
                @endif
            </li>
        @empty
            <li class="rounded-card bg-surface p-4 shadow-soft"><x-empty icon="users-round" title="Tidak ada transaksi di rentang ini" /></li>
        @endforelse
        @if ($rows->isNotEmpty())
            <li class="flex items-center justify-between gap-3 rounded-card bg-primary-soft p-4 font-bold"><span>Total · {{ $rows->sum('trx') }} transaksi</span><span>{{ rupiah($rows->sum('amount')) }}</span></li>
        @endif
    </ul>

    <x-table caption="Rekap per kasir" class="max-md:hidden">
        <thead>
            <tr>
                <th scope="col" class="th">Kasir</th>
                <th scope="col" class="th text-right">Transaksi</th>
                <th scope="col" class="th text-right">Total QRIS LUNAS</th>
                <th scope="col" class="th">Ditandai LAP-08</th>
                <th scope="col" class="th">Pertama – terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @php $user = $users->get($row->cashier_id); @endphp
                <tr>
                    <td class="td"><span class="font-bold">{{ $user?->name }}</span> @if ($user)<x-role-chip :user="$user" class="ml-1" />@endif</td>
                    <td class="td td-num">{{ $row->trx }}</td>
                    <td class="td td-num text-[16px]">{{ rupiah($row->amount) }}</td>
                    <td class="td text-[14px]">
                        @if ($row->by_admin)<x-chip tone="warning" icon="shield">{{ $row->by_admin }} dilayani Admin</x-chip>@endif
                        @if ($row->self_supplied)<x-chip tone="warning">{{ $row->self_supplied }} barang sendiri</x-chip>@endif
                        @if (! $row->by_admin && ! $row->self_supplied)<span class="text-ink-3">-</span>@endif
                    </td>
                    <td class="td text-caption text-ink-3">{{ wib_datetime($row->first_at) }} – {{ wib_time($row->last_at) }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="users-round" title="Tidak ada transaksi di rentang ini" /></td></tr>
            @endforelse
            @if ($rows->isNotEmpty())
                <tr><td class="td font-bold">Total</td><td class="td td-num">{{ $rows->sum('trx') }}</td><td class="td td-num text-[16px]">{{ rupiah($rows->sum('amount')) }}</td><td class="td" colspan="2"></td></tr>
            @endif
        </tbody>
    </x-table>
</x-layouts.app>

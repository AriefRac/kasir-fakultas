<x-layouts.app title="Audit log">
    <x-page-header title="Audit log" subtitle="Siapa, kapan, aksi, data sebelum/sesudah, dan alamat IP. Hanya bisa ditambah.">
        <x-slot:actions>
            <x-button variant="soft" :href="route('audit.cancellations')" icon="circle-x">Log pembatalan kasir</x-button>
            <x-button variant="secondary" :href="route('reports.download', ['LAP-09', 'from' => request('from', today()->subDays(30)->toDateString()), 'to' => request('to', today()->toDateString()), 'action' => request('action')])" icon="download">CSV</x-button>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
        <x-select name="action" label="Aksi" :options="$actions" :value="request('action')" placeholder="Semua aksi" class="w-72" />
        <x-select name="user" label="Pengguna" :options="$users" :value="request('user')" placeholder="Semua" class="w-56" />
        <x-input name="from" type="date" label="Dari" :value="request('from')" class="w-44" />
        <x-input name="to" type="date" label="Sampai" :value="request('to')" class="w-44" />
        <x-button variant="secondary" icon="search">Terapkan</x-button>
    </form>

    <x-table caption="Audit log">
        <thead>
            <tr>
                <th scope="col" class="th">Waktu</th>
                <th scope="col" class="th">Pengguna</th>
                <th scope="col" class="th">Aksi</th>
                <th scope="col" class="th">Data</th>
                <th scope="col" class="th">Perubahan</th>
                <th scope="col" class="th">IP</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($logs as $log)
                <tr class="align-top">
                    <td class="td whitespace-nowrap text-caption">{{ wib_datetime($log->created_at) }}</td>
                    <td class="td">{{ $log->user?->name ?? 'Sistem' }}</td>
                    <td class="td"><span class="font-semibold">{{ $log->actionLabel() }}</span><div class="text-caption text-ink-3">{{ $log->action }}</div></td>
                    <td class="td text-caption text-ink-2">{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '-' }}</td>
                    <td class="td max-w-[420px] text-caption">
                        @if ($log->before)<div class="break-words text-ink-3"><b>Sebelum:</b> {{ json_encode($log->before, JSON_UNESCAPED_UNICODE) }}</div>@endif
                        @if ($log->after)<div class="break-words"><b>Sesudah:</b> {{ \Illuminate\Support\Str::limit(json_encode($log->after, JSON_UNESCAPED_UNICODE), 400) }}</div>@endif
                    </td>
                    <td class="td text-caption text-ink-3">{{ $log->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="history" title="Belum ada catatan" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $logs->links() }}
</x-layouts.app>

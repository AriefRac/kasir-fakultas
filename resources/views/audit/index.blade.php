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
                    <td class="td min-w-64 max-w-[420px] text-[14px]">
                        @php $changes = \App\Support\AuditChanges::rows($log->before, $log->after); @endphp
                        @if ($changes === [])
                            <span class="text-ink-3">-</span>
                        @else
                            <dl class="space-y-1">
                                @foreach ($changes as $change)
                                    <div class="flex flex-wrap gap-x-2">
                                        <dt class="text-ink-3">{{ $change['label'] }}</dt>
                                        <dd class="break-words">
                                            @if ($change['before'] !== null && $change['after'] !== null && $change['before'] !== $change['after'])
                                                <span class="text-ink-3 line-through">{{ $change['before'] }}</span>
                                                <x-icon name="arrow-right" class="inline size-3.5 text-ink-3" />
                                                <span class="font-semibold">{{ $change['after'] }}</span>
                                            @elseif ($change['after'] !== null)
                                                <span class="font-semibold">{{ $change['after'] }}</span>
                                            @else
                                                <span class="text-ink-3 line-through">{{ $change['before'] }}</span> <span class="text-caption text-ink-3">(dihapus)</span>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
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

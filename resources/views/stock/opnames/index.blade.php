<x-layouts.app title="Stok opname">
    <x-page-header title="Stok" subtitle="Opname per showcase. Selisih minus yang disetujui ditanggung pengelola.">
        <x-slot:actions>@include('stock.partials.actions')</x-slot:actions>
    </x-page-header>
    @include('stock.nav')

    <x-table caption="Daftar opname">
        <thead>
            <tr>
                <th scope="col" class="th">Kode</th>
                <th scope="col" class="th">Showcase</th>
                <th scope="col" class="th">Diinput</th>
                <th scope="col" class="th text-right">Baris selisih</th>
                <th scope="col" class="th">Penyetuju</th>
                <th scope="col" class="th">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($opnames as $opname)
                <tr>
                    <td class="td"><a href="{{ route('stock.opnames.show', $opname) }}" class="font-bold text-primary hover:underline">{{ $opname->code }}</a></td>
                    <td class="td">{{ $opname->showcase->name }}</td>
                    <td class="td">{{ $opname->counter->name }} <span class="text-caption text-ink-3">({{ $opname->counter_role->label() }}) · {{ wib_datetime($opname->created_at) }}</span></td>
                    <td class="td td-num">{{ $opname->diff_lines }}</td>
                    <td class="td">{{ $opname->approver?->name ?? ($opname->approverRole() === \App\Enums\Role::Dosen ? 'Dosen Pengawas' : 'Admin') }}</td>
                    <td class="td"><x-status :value="$opname->status" /></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="clipboard-check" title="Belum ada opname" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $opnames->links() }}
</x-layouts.app>

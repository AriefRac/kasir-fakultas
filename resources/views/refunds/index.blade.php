@php $filters = ['' => 'Semua'] + \App\Enums\RefundStatus::options(); @endphp
<x-layouts.app title="Refund">
    <x-page-header title="Refund" subtitle="Disetujui Dosen Pengawas, lalu Admin mentransfer dana dan mengunggah bukti." />

    <div class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Filter status">
        @foreach ($filters as $value => $label)
            @php $active = (string) request('status', '') === (string) $value; $count = $value === '' ? $counts->sum() : ($counts[$value] ?? 0); @endphp
            <a href="{{ route('refunds.index', array_filter(['status' => $value])) }}" aria-pressed="{{ $active ? 'true' : 'false' }}"
               @class(['inline-flex h-11 items-center gap-2 rounded-full px-5 text-[15px] font-bold', 'bg-primary text-white' => $active, 'border border-line-chip bg-surface text-ink' => ! $active])>
                {{ $label }} <span @class(['text-caption', 'text-white' => $active, 'text-ink-3' => ! $active])>{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <x-table caption="Daftar refund">
        <thead>
            <tr>
                <th scope="col" class="th">Kode</th>
                <th scope="col" class="th">Transaksi</th>
                <th scope="col" class="th">Alasan</th>
                <th scope="col" class="th">Diajukan</th>
                <th scope="col" class="th text-right">Nilai</th>
                <th scope="col" class="th">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($refunds as $refund)
                <tr>
                    <td class="td"><a href="{{ route('refunds.show', $refund) }}" class="font-bold text-primary hover:underline">{{ $refund->code }}</a></td>
                    <td class="td"><a href="{{ route('transactions.show', $refund->transaction) }}" class="hover:underline">{{ $refund->transaction->number }}</a></td>
                    <td class="td max-w-72 text-[14px] text-ink-2">{{ $refund->reason }}</td>
                    <td class="td">{{ $refund->requester->name }}<div class="text-caption text-ink-3">{{ wib_datetime($refund->created_at) }}</div></td>
                    <td class="td td-num">{{ rupiah($refund->total) }}</td>
                    <td class="td"><x-status :value="$refund->status" /></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="undo-2" title="Belum ada refund" /></td></tr>
            @endforelse
        </tbody>
    </x-table>
    {{ $refunds->links() }}
</x-layouts.app>

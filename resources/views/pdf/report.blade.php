@extends('pdf.layout')

@section('content')
    @php $columns = $report['columns']; @endphp
    <table class="data">
        <thead>
            <tr>
                @foreach ($columns as $key => [$label, $type])
                    <th class="{{ in_array($type, ['money', 'int'], true) ? 'num' : '' }}">{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($columns as $key => [$label, $type])
                        <td class="{{ in_array($type, ['money', 'int'], true) ? 'num' : '' }} {{ $type === 'bool' && ! empty($row[$key]) ? 'flag' : '' }}">{{ \App\Services\ReportService::pdfValue($row[$key] ?? null, $type) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="muted">Tidak ada data untuk filter ini.</td></tr>
            @endforelse
            @if (! empty($report['totals']))
                <tr class="total">
                    @foreach ($columns as $key => [$label, $type])
                        @php $value = $report['totals'][$key] ?? null; @endphp
                        <td class="{{ in_array($type, ['money', 'int'], true) ? 'num' : '' }}">{{ is_string($value) ? $value : ($value === null ? '' : \App\Services\ReportService::pdfValue($value, $type)) }}</td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>

    @foreach ($report['sections'] as $section)
        <h2>{{ $section['title'] }}</h2>
        <table class="summary">
            @foreach ($section['items'] as $label => $value)
                <tr><td>{{ $label }}</td><td class="bold">{{ $value }}</td></tr>
            @endforeach
        </table>
    @endforeach

    @if ($report['signature'])
        <table class="sign">
            <tr>
                <td>Dibuat oleh<br><span class="muted">Admin Pengelola</span><div class="line">{{ $report['signature']['maker'] ?: '................................' }}</div></td>
                <td>Disetujui oleh<br><span class="muted">Dosen Pengawas · {{ $report['signature']['approved_at'] }}</span><div class="line">{{ $report['signature']['approver'] ?: '................................' }}</div></td>
            </tr>
        </table>
    @endif
@endsection

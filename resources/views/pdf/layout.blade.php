<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>{!! $pdfCss !!}</style>
</head>
<body>
    @if (! empty($draft))<div class="watermark">DRAF</div>@endif
    <div class="kop">
        <table>
            <tr>
                @if ($kop['logo'])<td style="width: 52px;"><img src="{{ $kop['logo'] }}" alt="Logo"></td>@endif
                <td>
                    <div class="unit">{{ $kop['unit'] }}</div>
                    <div class="addr">{{ $kop['address'] }}</div>
                </td>
            </tr>
        </table>
    </div>
    <h1>{{ $title }}</h1>
    <table class="meta">
        @foreach (($meta ?? []) as $label => $value)
            <tr><td>{{ $label }}</td><td class="bold">{{ $value }}</td></tr>
        @endforeach
        <tr><td>Dicetak</td><td>{{ wib_datetime($printedAt) }} WIB oleh {{ $printedBy }}</td></tr>
    </table>
    @yield('content')
</body>
</html>

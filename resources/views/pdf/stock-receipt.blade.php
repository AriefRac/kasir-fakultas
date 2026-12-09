@extends('pdf.layout')

@section('content')
    <table class="data">
        <thead>
            <tr>
                <th>No.</th>
                <th>Produk</th>
                <th>Showcase</th>
                <th class="num">Qty</th>
                <th>Kedaluwarsa</th>
                @if ($withCost)<th class="num">Harga jual dasar</th><th class="num">Nilai</th>@endif
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->movements as $i => $movement)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $movement->placement->product->name }}</td>
                    <td>{{ $movement->placement->showcase->name }}</td>
                    <td class="num">{{ $movement->qty }}</td>
                    <td>{{ $movement->expiry_date ? wib_date($movement->expiry_date) : '-' }}</td>
                    @if ($withCost)
                        <td class="num">{{ rupiah($movement->placement->product->base_selling_price) }}</td>
                        <td class="num">{{ rupiah($movement->placement->product->base_selling_price * $movement->qty) }}</td>
                    @endif
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="3">Total</td>
                <td class="num">{{ $receipt->movements->sum('qty') }}</td>
                <td></td>
                @if ($withCost)
                    <td></td>
                    <td class="num">{{ rupiah($receipt->movements->sum(fn ($m) => $m->qty * $m->placement->product->base_selling_price)) }}</td>
                @endif
            </tr>
        </tbody>
    </table>

    <p class="muted" style="margin-top: 10px;">Barang dititipkan secara konsinyasi. Supplier dibayar harga jual dasar dikurangi komisi pengelola, hanya untuk barang yang terjual; barang tidak laku diretur.@if ($receipt->note) Catatan: {{ $receipt->note }}@endif</p>

    <table class="sign">
        <tr>
            <td>Penitip (supplier)<div class="line">{{ $receipt->supplier->name }}</div></td>
            <td>Penerima<div class="line">{{ $receipt->receiver->name }}</div></td>
        </tr>
    </table>
@endsection

<?php

use App\Support\Money;
use App\Support\Wib;

it('formats rupiah like Rp16.600', function () {
    expect(Money::format(16600))->toBe('Rp16.600')
        ->and(Money::format(0))->toBe('Rp0')
        ->and(Money::format(1531500))->toBe('Rp1.531.500')
        ->and(Money::format(-11500))->toBe('−Rp11.500');
});

it('rounds the commission half up to Rp1', function (int $price, int $expected) {
    expect(Money::percentOf($price, 1500))->toBe($expected);
})->with([
    [2333, 350],
    [3333, 500],
    [7000, 1050],
    [2500, 375],
    [5000, 750],
    [4000, 600],
    [8000, 1200],
    [10, 2],
]);

it('parses rupiah input', function () {
    expect(Money::parse('16.600'))->toBe(16600)
        ->and(Money::parse('Rp1.000'))->toBe(1000)
        ->and(Money::parse(''))->toBeNull();
});

it('formats basis points as percent', function () {
    expect(Money::bpToPercent(1500))->toBe('15%')
        ->and(Money::bpToPercent(1250))->toBe('12,5%');
});

it('uses Asia/Jakarta and Indonesian date format', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(Wib::date('2026-10-28 10:26:00'))->toBe('28 Okt 2026')
        ->and(Wib::time('2026-10-28 10:26:00'))->toBe('10.26 WIB');
});

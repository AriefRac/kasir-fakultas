<?php

use App\Enums\DashboardPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-13 09:00'));
    $this->admin = admin();
    $cashier = kasir();
    $placement = placementWithStock(4000, rakUmum(), 50);

    $this->today = sell($cashier, [[$placement, 1]]);
    $this->earlierThisMonth = sell($cashier, [[$placement, 2]]);
    $this->lastMonth = sell($cashier, [[$placement, 3]]);

    DB::table('transactions')->where('id', $this->earlierThisMonth->id)->update(['paid_at' => '2026-11-02 10:00:00']);
    DB::table('transactions')->where('id', $this->lastMonth->id)->update(['paid_at' => '2026-10-25 10:00:00']);
});

it('summarises today by default and greets by the WIB hour', function () {
    $this->actingAs($this->admin)->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('selectedPeriod', DashboardPeriod::Today)
        ->assertViewHas('omzet', $this->today->total)
        ->assertViewHas('count', 1)
        ->assertViewHas('greeting', 'Selamat pagi')
        ->assertViewHas('itemsChange', null);
});

it('filters the summary by the selected period', function (string $period, array $included) {
    $expected = collect($included)->sum(fn (string $key) => $this->{$key}->total);

    $this->actingAs($this->admin)->get(route('dashboard', ['period' => $period]))
        ->assertOk()
        ->assertViewHas('omzet', $expected)
        ->assertViewHas('count', count($included))
        ->assertSee(DashboardPeriod::from($period)->label());
})->with([
    'week' => ['week', ['today']],
    'month' => ['month', ['today', 'earlierThisMonth']],
    'year' => ['year', ['today', 'earlierThisMonth', 'lastMonth']],
]);

it('falls back to today for an unknown period', function () {
    $this->actingAs($this->admin)->get(route('dashboard', ['period' => 'decade']))
        ->assertOk()
        ->assertViewHas('selectedPeriod', DashboardPeriod::Today);
});

it('builds a 12 month revenue trend ending this month', function () {
    $response = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
    $months = $response->viewData('months');

    expect($months)->toHaveCount(12)
        ->and($months->last()['month']->format('Y-m'))->toBe('2026-11')
        ->and($months->last()['total'])->toBe($this->today->total + $this->earlierThisMonth->total)
        ->and($months[10]['total'])->toBe($this->lastMonth->total);
});

it('compares items sold with the previous period of equal length', function () {
    $this->actingAs($this->admin)->get(route('dashboard', ['period' => 'month']))
        ->assertOk()
        ->assertViewHas('itemsSold', 3)
        ->assertViewHas('itemsChange', 0.0);
});

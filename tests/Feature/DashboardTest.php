<?php

use App\Enums\DashboardPeriod;
use App\Models\TransactionItem;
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

it('shows the manager commission card as the sum of commission_unit times qty', function () {
    $commissionToday = (int) TransactionItem::query()->where('transaction_id', $this->today->id)->get()->sum(fn (TransactionItem $item) => $item->commission_unit * $item->qty);
    $commissionThisMonth = (int) TransactionItem::query()->whereIn('transaction_id', [$this->today->id, $this->earlierThisMonth->id])->get()->sum(fn (TransactionItem $item) => $item->commission_unit * $item->qty);

    expect($commissionToday)->toBe(600)
        ->and($commissionThisMonth)->toBe(1800);

    $this->actingAs($this->admin)->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('commission', $commissionToday)
        ->assertViewMissing('markup')
        ->assertSee('Komisi')
        ->assertSee('Rp600')
        ->assertDontSee('Markup')
        ->assertDontSee('markup');

    $this->actingAs(dosen())->get(route('dashboard', ['period' => 'month']))
        ->assertOk()
        ->assertViewHas('commission', $commissionThisMonth)
        ->assertSee('Komisi');
});

it('keeps the commission card away from cashiers', function () {
    $this->actingAs(kasir())->get(route('dashboard'))->assertForbidden();
});

it('offers the period picker as links that keep the other periods one tap away', function () {
    $html = $this->actingAs($this->admin)->get(route('dashboard', ['period' => 'week']))->assertOk()->getContent();
    $menu = str($html)->after('data-period-menu')->before('</ul>')->toString();

    foreach (DashboardPeriod::cases() as $option) {
        expect($menu)->toContain(route('dashboard', ['period' => $option->value]));
    }
    expect($menu)->toContain('aria-current="true"');
    expect($html)->not->toContain('<select id="period"');
});

it('uses an arrow icon for the stat card detail links', function () {
    $html = $this->actingAs($this->admin)->get(route('dashboard'))->getContent();

    $arrowPath = str(svg('lucide-arrow-up-right')->toHtml())->after('>')->before('</svg>')->trim()->toString();
    $dotsPath = str(svg('lucide-ellipsis')->toHtml())->after('>')->before('</svg>')->trim()->toString();
    $detailLinks = str($html)->after('aria-label="Lihat detail')->toString();

    expect($detailLinks)->toContain($arrowPath)->not->toContain($dotsPath);
});

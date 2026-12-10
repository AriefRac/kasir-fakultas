<?php

use App\Services\MutationMatcher;
use Carbon\CarbonImmutable;

/**
 * Toleransi default 10 menit, dinyatakan dalam detik (satuan masukan matcher).
 */
const MATCHER_TOLERANCE = 600;

/**
 * @return array{id:int, amount:int, at:CarbonImmutable}
 */
function matcherEntry(int $id, string $time, int $amount = 4000): array
{
    return ['id' => $id, 'amount' => $amount, 'at' => CarbonImmutable::parse('2026-12-01 '.$time, 'Asia/Jakarta')];
}

it('pairs a balanced cluster in time order', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:01'), matcherEntry(2, '10:03')],
        [matcherEntry(11, '10:02'), matcherEntry(12, '10:04')],
        MATCHER_TOLERANCE,
    );

    expect($result)->toBe([
        'pairs' => [1 => 11, 2 => 12],
        'needs_review_payment_ids' => [],
        'needs_review_mutation_ids' => [],
        'unmatched_payment_ids' => [],
        'unmatched_mutation_ids' => [],
    ]);
});

it('pairs in time order regardless of input order', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(2, '10:03'), matcherEntry(1, '10:01')],
        [matcherEntry(12, '10:04'), matcherEntry(11, '10:02')],
        MATCHER_TOLERANCE,
    );

    expect($result['pairs'])->toBe([1 => 11, 2 => 12]);
});

it('sends every member of an unbalanced cluster to review', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:01'), matcherEntry(2, '10:03')],
        [matcherEntry(11, '10:02')],
        MATCHER_TOLERANCE,
    );

    expect($result)->toBe([
        'pairs' => [],
        'needs_review_payment_ids' => [1, 2],
        'needs_review_mutation_ids' => [11],
        'unmatched_payment_ids' => [],
        'unmatched_mutation_ids' => [],
    ]);
});

it('does not pair entries that fall in different clusters', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:01')],
        [matcherEntry(11, '10:30')],
        MATCHER_TOLERANCE,
    );

    expect($result)->toBe([
        'pairs' => [],
        'needs_review_payment_ids' => [],
        'needs_review_mutation_ids' => [],
        'unmatched_payment_ids' => [1],
        'unmatched_mutation_ids' => [11],
    ]);
});

it('joins a chain of nearby entries into one cluster', function () {
    // 10.00 dan 10.18 berjarak 18 menit, tetapi tersambung lewat 10.09.
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:00'), matcherEntry(2, '10:18')],
        [matcherEntry(11, '10:09')],
        MATCHER_TOLERANCE,
    );

    expect($result['pairs'])->toBe([])
        ->and($result['needs_review_payment_ids'])->toBe([1, 2])
        ->and($result['needs_review_mutation_ids'])->toBe([11])
        ->and($result['unmatched_payment_ids'])->toBe([])
        ->and($result['unmatched_mutation_ids'])->toBe([]);
});

it('processes different amounts separately', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:01', 4000), matcherEntry(2, '10:02', 5000)],
        [matcherEntry(11, '10:03', 5000), matcherEntry(12, '10:04', 4000)],
        MATCHER_TOLERANCE,
    );

    expect($result)->toBe([
        'pairs' => [1 => 12, 2 => 11],
        'needs_review_payment_ids' => [],
        'needs_review_mutation_ids' => [],
        'unmatched_payment_ids' => [],
        'unmatched_mutation_ids' => [],
    ]);
});

it('does not let an entry of another amount bridge or unbalance a cluster', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:01', 4000)],
        [matcherEntry(11, '10:02', 4000), matcherEntry(12, '10:02', 5000)],
        MATCHER_TOLERANCE,
    );

    expect($result['pairs'])->toBe([1 => 11])
        ->and($result['needs_review_payment_ids'])->toBe([])
        ->and($result['needs_review_mutation_ids'])->toBe([])
        ->and($result['unmatched_mutation_ids'])->toBe([12]);
});

it('still matches when the gap equals the tolerance exactly', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:00:00')],
        [matcherEntry(11, '10:10:00')],
        MATCHER_TOLERANCE,
    );

    expect($result['pairs'])->toBe([1 => 11]);
});

it('does not match when the gap is one second over the tolerance', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:00:00')],
        [matcherEntry(11, '10:10:01')],
        MATCHER_TOLERANCE,
    );

    expect($result)->toBe([
        'pairs' => [],
        'needs_review_payment_ids' => [],
        'needs_review_mutation_ids' => [],
        'unmatched_payment_ids' => [1],
        'unmatched_mutation_ids' => [11],
    ]);
});

it('applies the tolerance in both directions', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:10:00'), matcherEntry(2, '11:10:01')],
        [matcherEntry(11, '10:00:00'), matcherEntry(12, '11:00:00')],
        MATCHER_TOLERANCE,
    );

    expect($result['pairs'])->toBe([1 => 11])
        ->and($result['unmatched_payment_ids'])->toBe([2])
        ->and($result['unmatched_mutation_ids'])->toBe([12]);
});

it('returns empty lists for empty input', function () {
    expect((new MutationMatcher)->pair([], [], MATCHER_TOLERANCE))->toBe([
        'pairs' => [],
        'needs_review_payment_ids' => [],
        'needs_review_mutation_ids' => [],
        'unmatched_payment_ids' => [],
        'unmatched_mutation_ids' => [],
    ]);
});

it('leaves payments without any mutation as unmatched, not needs_review', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:01'), matcherEntry(2, '10:03')],
        [],
        MATCHER_TOLERANCE,
    );

    expect($result)->toBe([
        'pairs' => [],
        'needs_review_payment_ids' => [],
        'needs_review_mutation_ids' => [],
        'unmatched_payment_ids' => [1, 2],
        'unmatched_mutation_ids' => [],
    ]);
});

it('leaves mutations without any payment as unmatched, not needs_review', function () {
    $result = (new MutationMatcher)->pair(
        [],
        [matcherEntry(11, '10:02'), matcherEntry(12, '10:04')],
        MATCHER_TOLERANCE,
    );

    expect($result)->toBe([
        'pairs' => [],
        'needs_review_payment_ids' => [],
        'needs_review_mutation_ids' => [],
        'unmatched_payment_ids' => [],
        'unmatched_mutation_ids' => [11, 12],
    ]);
});

it('sends an equal-count cluster to review when a time-ordered pair exceeds the tolerance', function () {
    // Satu klaster (0↔10, 1↔10, 20↔10, 20↔25, 20↔30), jumlah sama 3 vs 3,
    // tetapi pasangan urut waktu 10.01↔10.25 berjarak 24 menit (design §8.2).
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '10:00'), matcherEntry(2, '10:01'), matcherEntry(3, '10:20')],
        [matcherEntry(11, '10:10'), matcherEntry(12, '10:25'), matcherEntry(13, '10:30')],
        MATCHER_TOLERANCE,
    );

    expect($result['pairs'])->toBe([])
        ->and($result['needs_review_payment_ids'])->toBe([1, 2, 3])
        ->and($result['needs_review_mutation_ids'])->toBe([11, 12, 13]);
});

it('handles balanced and unbalanced clusters of the same amount independently', function () {
    $result = (new MutationMatcher)->pair(
        [matcherEntry(1, '09:00'), matcherEntry(2, '10:01'), matcherEntry(3, '10:03'), matcherEntry(4, '12:00')],
        [matcherEntry(11, '09:05'), matcherEntry(12, '10:02')],
        MATCHER_TOLERANCE,
    );

    expect($result)->toBe([
        'pairs' => [1 => 11],
        'needs_review_payment_ids' => [2, 3],
        'needs_review_mutation_ids' => [12],
        'unmatched_payment_ids' => [4],
        'unmatched_mutation_ids' => [],
    ]);
});

it('rejects a negative tolerance', function () {
    (new MutationMatcher)->pair([], [], -1);
})->throws(InvalidArgumentException::class);

<?php

namespace App\Services;

use DateTimeInterface;
use InvalidArgumentException;

/**
 * Algoritma pencocokan otomatis pembayaran ↔ mutasi bank sebagai fungsi murni, tanpa database
 * (FR-REK-03 v2.1, design §8.2, TD-2). `ReconciliationService::autoMatch` memilih kandidat,
 * memanggil kelas ini, lalu menulis hasilnya.
 *
 * Aturan:
 * - Hanya entri bernominal sama yang bisa satu klaster; tiap nominal diproses terpisah.
 * - Pembayaran p dan mutasi m bertetangga jika |p.at − m.at| ≤ toleransi (inklusif, dalam detik).
 *   Klaster = komponen terhubung dari graf itu, jadi rantai 10.00, 10.09, 10.18 (t = 10 menit)
 *   menjadi satu klaster walau ujungnya berjarak 18 menit.
 * - Klaster satu sisi (hanya pembayaran atau hanya mutasi) → sisa tanpa lawan, bukan needs_review.
 * - Jumlah pembayaran = jumlah mutasi dan setiap pasangan urut waktu (ke-i ↔ ke-i) berjarak
 *   ≤ toleransi → dipasangkan urut waktu.
 * - Selain itu → seluruh anggota klaster (kedua sisi) needs_review.
 *
 * Selisih waktu dihitung dalam detik penuh (Unix timestamp); pecahan detik diabaikan.
 *
 * @phpstan-type MatchEntry array{id:int, amount:int, at:DateTimeInterface}
 * @phpstan-type MatchResult array{
 *     pairs: array<int, int>,
 *     needs_review_payment_ids: list<int>,
 *     needs_review_mutation_ids: list<int>,
 *     unmatched_payment_ids: list<int>,
 *     unmatched_mutation_ids: list<int>
 * }
 */
class MutationMatcher
{
    /**
     * @param  list<MatchEntry>  $payments  pembayaran; `at` = waktu konfirmasi (`confirmed_at`)
     * @param  list<MatchEntry>  $mutations  mutasi bank; `at` = waktu mutasi (`occurred_at`)
     * @param  int  $toleranceSeconds  toleransi waktu dalam detik (setting menit × 60), ≥ 0
     * @return MatchResult `pairs` berkunci payment_id → mutation_id, urut payment_id; daftar id urut naik
     */
    public function pair(array $payments, array $mutations, int $toleranceSeconds): array
    {
        if ($toleranceSeconds < 0) {
            throw new InvalidArgumentException('Toleransi waktu tidak boleh negatif.');
        }

        $result = [
            'pairs' => [],
            'needs_review_payment_ids' => [],
            'needs_review_mutation_ids' => [],
            'unmatched_payment_ids' => [],
            'unmatched_mutation_ids' => [],
        ];

        $amounts = array_unique(array_merge(
            array_column($payments, 'amount'),
            array_column($mutations, 'amount'),
        ));

        foreach ($amounts as $amount) {
            $paymentsOfAmount = $this->sortedByTime(array_values(array_filter(
                $payments,
                fn (array $payment): bool => $payment['amount'] === $amount,
            )));
            $mutationsOfAmount = $this->sortedByTime(array_values(array_filter(
                $mutations,
                fn (array $mutation): bool => $mutation['amount'] === $amount,
            )));

            foreach ($this->clusters($paymentsOfAmount, $mutationsOfAmount, $toleranceSeconds) as [$clusterPayments, $clusterMutations]) {
                $this->resolveCluster($clusterPayments, $clusterMutations, $toleranceSeconds, $result);
            }
        }

        ksort($result['pairs']);
        foreach (['needs_review_payment_ids', 'needs_review_mutation_ids', 'unmatched_payment_ids', 'unmatched_mutation_ids'] as $key) {
            sort($result[$key]);
        }

        return $result;
    }

    /**
     * Komponen terhubung dari graf bipartit p—m (union-find). Entri di dalam klaster tetap urut waktu.
     *
     * @param  list<MatchEntry>  $payments  sudah urut waktu
     * @param  list<MatchEntry>  $mutations  sudah urut waktu
     * @return list<array{0: list<MatchEntry>, 1: list<MatchEntry>}>
     */
    private function clusters(array $payments, array $mutations, int $toleranceSeconds): array
    {
        $paymentCount = count($payments);
        $parent = range(0, $paymentCount + count($mutations) - 1);

        $find = function (int $node) use (&$parent): int {
            while ($parent[$node] !== $node) {
                $parent[$node] = $parent[$parent[$node]];
                $node = $parent[$node];
            }

            return $node;
        };

        foreach ($payments as $paymentIndex => $payment) {
            foreach ($mutations as $mutationIndex => $mutation) {
                if ($this->secondsApart($payment, $mutation) <= $toleranceSeconds) {
                    $parent[$find($paymentIndex)] = $find($paymentCount + $mutationIndex);
                }
            }
        }

        /** @var array<int, array{0: list<MatchEntry>, 1: list<MatchEntry>}> $clusters */
        $clusters = [];
        foreach ($payments as $paymentIndex => $payment) {
            $clusters[$find($paymentIndex)][0][] = $payment;
        }
        foreach ($mutations as $mutationIndex => $mutation) {
            $clusters[$find($paymentCount + $mutationIndex)][1][] = $mutation;
        }

        return array_values(array_map(
            fn (array $cluster): array => [$cluster[0] ?? [], $cluster[1] ?? []],
            $clusters,
        ));
    }

    /**
     * @param  list<MatchEntry>  $payments
     * @param  list<MatchEntry>  $mutations
     * @param  MatchResult  $result
     */
    private function resolveCluster(array $payments, array $mutations, int $toleranceSeconds, array &$result): void
    {
        if ($mutations === []) {
            array_push($result['unmatched_payment_ids'], ...array_column($payments, 'id'));

            return;
        }

        if ($payments === []) {
            array_push($result['unmatched_mutation_ids'], ...array_column($mutations, 'id'));

            return;
        }

        if ($this->canPairInTimeOrder($payments, $mutations, $toleranceSeconds)) {
            foreach ($payments as $index => $payment) {
                $result['pairs'][$payment['id']] = $mutations[$index]['id'];
            }

            return;
        }

        array_push($result['needs_review_payment_ids'], ...array_column($payments, 'id'));
        array_push($result['needs_review_mutation_ids'], ...array_column($mutations, 'id'));
    }

    /**
     * @param  list<MatchEntry>  $payments
     * @param  list<MatchEntry>  $mutations
     */
    private function canPairInTimeOrder(array $payments, array $mutations, int $toleranceSeconds): bool
    {
        if (count($payments) !== count($mutations)) {
            return false;
        }

        foreach ($payments as $index => $payment) {
            if ($this->secondsApart($payment, $mutations[$index]) > $toleranceSeconds) {
                return false;
            }
        }

        return true;
    }

    /**
     * Urut waktu, lalu id agar hasil deterministik saat waktunya sama.
     *
     * @param  list<MatchEntry>  $entries
     * @return list<MatchEntry>
     */
    private function sortedByTime(array $entries): array
    {
        usort($entries, fn (array $left, array $right): int => [$left['at']->getTimestamp(), $left['id']] <=> [$right['at']->getTimestamp(), $right['id']]);

        return $entries;
    }

    /**
     * @param  MatchEntry  $payment
     * @param  MatchEntry  $mutation
     */
    private function secondsApart(array $payment, array $mutation): int
    {
        return abs($payment['at']->getTimestamp() - $mutation['at']->getTimestamp());
    }
}

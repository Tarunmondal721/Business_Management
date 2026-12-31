<?php

namespace App\Services;

use App\Models\Payment;
use App\Support\PartyType;
use Illuminate\Support\Facades\DB;

/** Party balances and allocation of payments to bills. */
class Accounts
{
    /**
     * Recompute paid_amount on every bill of a party from its payments: payments aimed at
     * a specific bill settle it first, the rest clear the opening balance and then the
     * oldest bills. Deterministic, so edits and deletions can never drift.
     */
    public function reallocate(string $type, int $partyId): void
    {
        DB::transaction(function () use ($type, $partyId) {
            $config = PartyType::get($type);
            $party = $config['model']::whereKey($partyId)->lockForUpdate()->first();
            if (! $party) {
                return;
            }

            $documents = PartyType::documents($type)->where($config['key'], $partyId)
                ->orderBy($config['date'])->orderBy('id')->get()->keyBy('id');
            $paid = $documents->map(fn () => 0.0)->all();

            $pool = 0.0;
            $payments = Payment::withoutGlobalScope('branch')->where('party_type', $type)->where('party_id', $partyId)->get();
            foreach ($payments as $payment) {
                $amount = $payment->direction === $config['natural'] ? (float) $payment->amount : -(float) $payment->amount;
                $target = $payment->target_id;
                if ($amount > 0 && $target && isset($documents[$target])) {
                    $applied = min($amount, $documents[$target]->{$config['amount']} - $paid[$target]);
                    $paid[$target] += $applied;
                    $amount -= $applied;
                }
                $pool += $amount;
            }

            $pool -= max(0, (float) $party->opening_balance);
            $pool += max(0, -(float) $party->opening_balance);

            foreach ($documents as $id => $document) {
                $applied = max(0, min($pool, $document->{$config['amount']} - $paid[$id]));
                $pool -= $applied;
                $value = round($paid[$id] + $applied, 2);
                if (round($document->paid_amount, 2) !== $value) {
                    $document->newQueryWithoutScopes()->whereKey($id)->update(['paid_amount' => $value]);
                }
            }
        });
    }

    /**
     * Outstanding per party. Positive = they owe us (customers, agents) or we owe them (suppliers).
     *
     * @return array<int, float> keyed by party id
     */
    public function balances(string $type, ?array $ids = null): array
    {
        $config = PartyType::get($type);
        $only = fn ($query, $column) => $ids === null ? $query : $query->whereIn($column, $ids);

        $opening = $only($config['model']::query(), 'id')->pluck('opening_balance', 'id');
        $billed = $only(PartyType::documents($type), $config['key'])
            ->groupBy($config['key'])->selectRaw("{$config['key']} as party, sum({$config['amount']}) as total")->pluck('total', 'party');
        $paid = $only(Payment::withoutGlobalScope('branch')->where('party_type', $type), 'party_id')
            ->groupBy('party_id')
            ->selectRaw('party_id, sum(case when direction = ? then amount else -amount end) as total', [$config['natural']])
            ->pluck('total', 'party_id');

        return $opening->map(fn ($value, $id) => round($value + ($billed[$id] ?? 0) - ($paid[$id] ?? 0), 2))->all();
    }

    public function balance(string $type, int $partyId): float
    {
        return $this->balances($type, [$partyId])[$partyId] ?? 0.0;
    }
}

<?php

namespace App\Services;

use App\Models\Departureproduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Dispatch -> arrival at the market -> agent's bill (settlement). */
class ConsignmentService
{
    public function __construct(private StockService $stock, private Accounts $accounts) {}

    /**
     * @param  array  $data  consignment header
     * @param  array  $dispatch  lines: fish_id, quantity (bags), weight (kg per bag)
     * @param  array  $bill  lines: fish_id, quantity, weight, price (per kg)
     * @param  array  $arrival  arrival_date, billing_date, attachment names to add
     */
    public function save(?Departureproduct $consignment, array $data, array $dispatch, array $bill, array $arrival): Departureproduct
    {
        return DB::transaction(function () use ($consignment, $data, $dispatch, $bill, $arrival) {
            $previousSeller = $consignment?->seller_id;
            if ($consignment) {
                $this->stock->reverse('consignment', $consignment->id);
            }

            $dispatchRows = collect($dispatch)->map(fn ($row) => [
                'departure_fish_id' => $row['fish_id'],
                'departure_quantity' => $row['quantity'],
                'departure_weight' => $row['weight'],
                'departure_unit' => 'KG',
                'departure_total_weight' => round($row['quantity'] * $row['weight'], 2),
            ]);
            $billRows = collect($bill)->map(fn ($row) => [
                'arrival_fish_id' => $row['fish_id'],
                'bill_quantity' => $row['quantity'],
                'bill_weight' => $row['weight'],
                'bill_unit' => 'KG',
                'bill_price' => $row['price'],
                'bill_total_weight' => round($row['quantity'] * $row['weight'], 2),
                'bill_total_price' => round($row['quantity'] * $row['weight'] * $row['price'], 2),
            ]);

            $settled = $billRows->isNotEmpty();
            $gross = round($billRows->sum('bill_total_price'), 2);
            $commission = $settled ? round($gross * ($data['commission_percent'] ?? 0) / 100, 2) : 0;
            $deductions = $settled ? (float) ($data['other_deductions'] ?? 0) : 0;
            $net = round($gross - $commission - $deductions, 2);
            if ($settled && $net < 0) {
                throw ValidationException::withMessages(['other_deductions' => 'Deductions cannot exceed the bill amount.']);
            }

            $data = [
                ...$data,
                'total_weight' => round($data['total_quantity'] * $data['weight_per_bag'], 2),
                'total_booking_cost' => round($data['total_quantity'] * $data['booking_cost_per_bag'], 2),
                'commission_percent' => $data['commission_percent'] ?? 0,
                'gross_amount' => $gross,
                'commission_amount' => $commission,
                'other_deductions' => $deductions,
                'net_amount' => $net,
                'status' => $settled ? 'settled' : (empty($arrival['arrival_date']) ? 'dispatched' : 'arrived'),
                'paid_amount' => 0,
                'cost_amount' => 0,
            ];

            if ($consignment) {
                $consignment->update($data);
                $consignment->fishes()->get()->each->delete(); // soft delete keeps the history
            } else {
                $consignment = Departureproduct::create($data + ['number' => Sequence::next('CN')]);
            }

            $record = $consignment->arrival()->first() ?? $consignment->arrival()->make();
            $record->fill([
                'company_id' => $consignment->company_id,
                'arrival_date' => $arrival['arrival_date'] ?? null,
                'billing_date' => $arrival['billing_date'] ?? null,
                'attachment' => json_encode([...$record->files(), ...($arrival['files'] ?? [])]),
            ])->save();

            $dispatchRows->each(fn ($row) => $consignment->fishes()->create($row));
            $billRows->each(fn ($row) => $consignment->fishes()->create($row + ['arrival_id' => $record->id]));

            if ($consignment->storage_location_id) {
                $cost = 0;
                foreach ($dispatchRows as $row) {
                    $cost += $this->stock->issue($row['departure_fish_id'], $consignment->storage_location_id,
                        $row['departure_total_weight'], $consignment->departure_date->toDateString(), 'consignment', $consignment->id);
                }
                $consignment->update(['cost_amount' => $cost]);
            }

            $this->reallocate($consignment->seller_id, $previousSeller);

            return $consignment->refresh();
        });
    }

    public function delete(Departureproduct $consignment): void
    {
        DB::transaction(function () use ($consignment) {
            $this->stock->reverse('consignment', $consignment->id);
            $consignment->fishes()->get()->each->delete();
            $consignment->arrival()->first()?->delete();
            $consignment->update(['status' => 'cancelled', 'paid_amount' => 0]);
            $consignment->delete();
            $this->reallocate($consignment->seller_id);
        });
    }

    private function reallocate(?int ...$sellers): void
    {
        foreach (array_unique(array_filter($sellers)) as $id) {
            $this->accounts->reallocate('seller', $id);
        }
    }
}

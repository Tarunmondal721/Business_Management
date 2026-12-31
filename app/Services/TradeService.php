<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Purchases and sales share one life cycle: order -> completed -> cancelled.
 * Stock and party balances only change for completed documents.
 */
class TradeService
{
    public function __construct(private StockService $stock, private Accounts $accounts) {}

    /**
     * @param  class-string<Purchase|Sale>  $class
     */
    public function save(string $class, ?Model $document, array $data, array $items): Model
    {
        return DB::transaction(function () use ($class, $document, $data, $items) {
            [$type, $key] = $this->meta($class);
            $previousParty = $document?->$key;

            $lines = collect($items)->map(fn ($item) => [...$item, 'amount' => round($item['weight_kg'] * $item['rate'], 2)]);
            $subtotal = round($lines->sum('amount'), 2);
            $total = round($subtotal - ($data['discount'] ?? 0) + ($data['other_charges'] ?? 0), 2);
            if ($total < 0) {
                throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the bill amount.']);
            }

            $data = [...$data, 'subtotal' => $subtotal, 'total' => $total,
                'discount' => $data['discount'] ?? 0, 'other_charges' => $data['other_charges'] ?? 0];

            // Correcting notes or dates must not require reversing stock that may already be sold.
            $stockChanged = ! $document || $this->stockSignature($document, $document->status, $document->items->all())
                !== $this->stockSignature($document->replicate()->fill($data), $data['status'], $lines->all());

            if ($document) {
                if ($stockChanged) {
                    $this->revertStock($document);
                } else {
                    $costs = $document->items->pluck('cost_amount')->all();
                    $lines = $lines->values()->map(fn ($line, $i) => $document instanceof Sale ? [...$line, 'cost_amount' => $costs[$i]] : $line);
                }
                $document->update($data);
                $document->items()->delete();
            } else {
                $document = $class::create($data + [
                    'number' => Sequence::next($class === Purchase::class ? 'PO' : 'SO'),
                    'created_by' => auth()->id(),
                ]);
            }
            $document->items()->createMany($lines->all());
            $document->load('items');

            if ($stockChanged) {
                $this->applyStock($document);
            }
            $this->accounts->reallocate($type, $document->$key);
            if ($previousParty && $previousParty != $document->$key) {
                $this->accounts->reallocate($type, $previousParty);
            }

            return $document->refresh();
        });
    }

    public function cancel(Model $document): void
    {
        DB::transaction(function () use ($document) {
            [$type, $key] = $this->meta($document::class);
            $this->revertStock($document);
            $document->update(['status' => 'cancelled', 'paid_amount' => 0] + ($document instanceof Sale ? ['cost_amount' => 0, 'delivery_status' => null] : []));
            $this->accounts->reallocate($type, $document->$key);
        });
    }

    /** Everything about a document that affects quantities or cost in stock. */
    private function stockSignature(Model $document, string $status, array $lines): string
    {
        $values = [$status, $document->doc_date?->toDateString()];
        if ($document instanceof Purchase) {
            $values[] = round((float) $document->discount, 2);
            $values[] = round((float) $document->other_charges, 2);
        }
        foreach ($lines as $l) {
            $values[] = [(int) $l['fish_id'], (int) ($l['storage_location_id'] ?? 0), round((float) $l['weight_kg'], 2),
                $document instanceof Purchase ? round((float) $l['rate'], 2) : 0];
        }

        return json_encode($values);
    }

    private function applyStock(Model $document): void
    {
        if ($document->status !== 'completed') {
            return;
        }

        if ($document instanceof Purchase) {
            // Spread freight/ice charges and discounts over the lots so cost is the landed cost.
            $factor = $document->subtotal > 0 ? $document->total / $document->subtotal : 1;
            foreach ($document->items as $item) {
                if ($item->storage_location_id) {
                    $this->stock->receive($item->fish_id, $item->storage_location_id, $item->weight_kg,
                        round($item->rate * $factor, 2), $document->doc_date->toDateString(), 'purchase', $document->id);
                }
            }

            return;
        }

        $cost = 0;
        foreach ($document->items as $item) {
            if ($item->storage_location_id) {
                $itemCost = $this->stock->issue($item->fish_id, $item->storage_location_id, $item->weight_kg,
                    $document->doc_date->toDateString(), 'sale', $document->id);
                $item->update(['cost_amount' => $itemCost]);
                $cost += $itemCost;
            }
        }
        $document->update(['cost_amount' => $cost]);
    }

    private function revertStock(Model $document): void
    {
        if ($document->status === 'completed') {
            $this->stock->reverse($document instanceof Purchase ? 'purchase' : 'sale', $document->id);
        }
    }

    /** @return array{0: string, 1: string} party type and foreign key */
    private function meta(string $class): array
    {
        return $class === Purchase::class ? ['supplier', 'supplier_id'] : ['buyer', 'buyer_id'];
    }
}

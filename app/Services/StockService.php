<?php

namespace App\Services;

use App\Models\Fish;
use App\Models\StockLot;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lot-based stock ledger. Stock leaves oldest-first (FIFO), which gives fresh fish
 * the right rotation and every sale its true cost. Call inside a DB transaction.
 */
class StockService
{
    public function receive(int $fishId, int $locationId, float $qty, float $unitCost, $date, string $source, int $sourceId): void
    {
        $days = Fish::find($fishId)?->shelf_life_days;

        $lot = StockLot::create([
            'fish_id' => $fishId,
            'storage_location_id' => $locationId,
            'received_on' => $date,
            'expires_on' => $days ? now()->parse($date)->addDays($days) : null,
            'qty_in' => $qty,
            'qty_remaining' => $qty,
            'unit_cost' => $unitCost,
            'source_type' => $source,
            'source_id' => $sourceId,
        ]);
        $this->log($lot->id, $qty, $source, $sourceId, $date);
    }

    /** @return float cost of the fish taken out */
    public function issue(int $fishId, int $locationId, float $qty, $date, string $source, int $sourceId): float
    {
        $lots = StockLot::where('fish_id', $fishId)->where('storage_location_id', $locationId)
            ->where('qty_remaining', '>', 0)->orderBy('received_on')->orderBy('id')->lockForUpdate()->get();

        $available = round($lots->sum('qty_remaining'), 2);
        if (round($qty, 2) > $available) {
            throw ValidationException::withMessages(['stock' => sprintf(
                'Not enough stock of %s in %s: %s kg available, %s kg needed.',
                Fish::find($fishId)?->name, StorageLocation::withoutGlobalScope('branch')->find($locationId)?->name,
                number_format($available, 2), number_format($qty, 2),
            )]);
        }

        $cost = 0;
        foreach ($lots as $lot) {
            if ($qty <= 0.001) {
                break;
            }
            $take = round(min($qty, $lot->qty_remaining), 2);
            $lot->update(['qty_remaining' => round($lot->qty_remaining - $take, 2)]);
            $this->log($lot->id, -$take, $source, $sourceId, $date);
            $cost += $take * $lot->unit_cost;
            $qty = round($qty - $take, 2);
        }

        return round($cost, 2);
    }

    /** Undo everything a document did to stock. */
    public function reverse(string $source, int $sourceId): void
    {
        $movements = StockMovement::where('source_type', $source)->where('source_id', $sourceId)->get();

        foreach ($movements->where('qty', '<', 0) as $movement) {
            StockLot::whereKey($movement->stock_lot_id)->lockForUpdate()->first()?->increment('qty_remaining', -$movement->qty);
            $movement->delete();
        }

        foreach ($movements->where('qty', '>', 0) as $movement) {
            $lot = StockLot::whereKey($movement->stock_lot_id)->lockForUpdate()->first();
            if (! $lot) {
                continue;
            }
            if (round($lot->qty_remaining, 2) < round($lot->qty_in, 2)) {
                throw ValidationException::withMessages(['stock' => 'This stock has already been sold, dispatched or written off. Reverse those entries first.']);
            }
            $lot->delete(); // cascades to its movements
        }
    }

    public function onHand(int $fishId, int $locationId): float
    {
        return (float) StockLot::where('fish_id', $fishId)->where('storage_location_id', $locationId)->sum('qty_remaining');
    }

    private function log(int $lotId, float $qty, string $source, int $sourceId, $date): void
    {
        StockMovement::create([
            'stock_lot_id' => $lotId, 'qty' => $qty, 'source_type' => $source,
            'source_id' => $sourceId, 'moved_on' => $date, 'user_id' => auth()->id(),
        ]);
    }
}

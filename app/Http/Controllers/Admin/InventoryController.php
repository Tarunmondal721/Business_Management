<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockAdjustment;
use App\Models\StockLot;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\TemperatureLog;
use App\Services\StockService;
use App\Support\Options;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public const TYPES = ['opening' => 'Opening stock', 'wastage' => 'Wastage / spoilage', 'damage' => 'Damaged', 'quality_reject' => 'Quality rejected', 'correction' => 'Count correction'];

    public function __construct(private StockService $stock) {}

    public function index()
    {
        $locations = StorageLocation::orderBy('name')->get();
        $lots = StockLot::with('fish', 'location')->where('qty_remaining', '>', 0)
            ->whereIn('storage_location_id', $locations->pluck('id'))->orderBy('received_on')->get();

        return view('admin.inventory.index', compact('lots', 'locations'));
    }

    public function movements(Request $request)
    {
        $movements = StockMovement::with('lot.fish', 'lot.location')
            ->when($request->query('fish'), fn ($q, $v) => $q->whereHas('lot', fn ($q) => $q->where('fish_id', $v)))
            ->orderByDesc('moved_on')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('admin.inventory.movements', ['movements' => $movements, 'fish' => Options::fish()]);
    }

    public function adjustments()
    {
        return view('admin.inventory.adjustments', [
            'adjustments' => StockAdjustment::with('fish', 'location')->latest('adjusted_on')->latest('id')->paginate(20),
            'fish' => Options::fish(),
            'locations' => Options::storage(),
        ]);
    }

    public function storeAdjustment(Request $request)
    {
        $owned = fn (string $table) => Rule::exists($table, 'id')->where('company_id', Tenant::id());
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'fish_id' => ['required', $owned('fishs')],
            'storage_location_id' => ['required', $owned('storage_locations')],
            'adjusted_on' => 'required|date|before_or_equal:today',
            // Only a count correction can be positive or negative.
            'qty' => ['required', 'numeric', 'not_in:0', 'max:1000000', $request->input('type') === 'correction' ? 'min:-1000000' : 'min:0.01'],
            'unit_cost' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:500',
        ]);
        $location = StorageLocation::findOrFail($data['storage_location_id']);

        DB::transaction(function () use ($data, $location) {
            $qty = in_array($data['type'], ['wastage', 'damage', 'quality_reject']) ? -$data['qty'] : (float) $data['qty'];
            $adjustment = StockAdjustment::create(collect($data)->except('unit_cost')->all() + [
                'created_by' => auth()->id(), 'branch_id' => $location->branch_id,
            ]);

            if ($qty > 0) {
                $cost = (float) ($data['unit_cost'] ?? 0);
                $this->stock->receive($data['fish_id'], $location->id, $qty, $cost, $data['adjusted_on'], 'adjustment', $adjustment->id);
                $value = round($qty * $cost, 2);
            } else {
                $value = -$this->stock->issue($data['fish_id'], $location->id, -$qty, $data['adjusted_on'], 'adjustment', $adjustment->id);
            }
            $adjustment->update(['qty' => $qty, 'value' => $value]);
        });

        return back()->with('success', 'Stock updated.');
    }

    public function destroyAdjustment(string $id)
    {
        $adjustment = StockAdjustment::findOrFail($id);
        DB::transaction(function () use ($adjustment) {
            $this->stock->reverse('adjustment', $adjustment->id);
            $adjustment->delete();
        });

        return back()->with('success', 'Entry reversed.');
    }

    public function temperatures()
    {
        return view('admin.inventory.temperatures', [
            'locations' => Options::storage(),
            'logs' => TemperatureLog::with('location')->latest('recorded_at')->paginate(30),
        ]);
    }

    public function storeTemperature(Request $request)
    {
        $data = $request->validate([
            'storage_location_id' => ['required', Rule::exists('storage_locations', 'id')->where('company_id', Tenant::id())],
            'temperature' => 'required|numeric|between:-80,60',
            'recorded_at' => 'required|date|before_or_equal:now',
            'note' => 'nullable|string|max:255',
        ]);
        TemperatureLog::create($data + ['user_id' => auth()->id()]);

        return back()->with('success', 'Temperature recorded.');
    }
}

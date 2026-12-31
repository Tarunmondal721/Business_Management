<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Departureproduct;
use App\Models\Fish;
use App\Models\Sale;
use App\Models\StockLot;
use App\Models\StorageLocation;
use App\Services\Accounts;
use App\Support\PartyType;

/** Read-only JSON API (v1) for mobile apps and integrations. */
class ApiController extends Controller
{
    public function me()
    {
        $user = auth()->user();

        return ['name' => $user->name, 'company' => $user->company->name, 'role' => $user->role_name];
    }

    public function fish()
    {
        return Fish::active()->orderBy('name')->paginate(50, ['id', 'name', 'local_name', 'category']);
    }

    public function stock()
    {
        return ['data' => StockLot::where('qty_remaining', '>', 0)->whereIn('storage_location_id', StorageLocation::pluck('id'))
            ->groupBy('fish_id', 'storage_location_id')->selectRaw('fish_id, storage_location_id, sum(qty_remaining) as quantity_kg')->get()];
    }

    public function balances(string $type, Accounts $accounts)
    {
        abort_unless(auth()->user()->can(PartyType::get($type)['permission'].'.view'), 403);
        $names = PartyType::model($type)::pluck('name', 'id');

        return ['data' => collect($accounts->balances($type))->map(fn ($v, $id) => ['id' => $id, 'name' => $names[$id] ?? null, 'outstanding' => $v])->values()];
    }

    public function sales()
    {
        return Sale::with('items')->latest('doc_date')->paginate(50);
    }

    public function consignments()
    {
        return Departureproduct::with('dispatchItems', 'billItems')->latest('departure_date')->paginate(50);
    }
}

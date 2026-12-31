<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A consignment: fish dispatched to a market agent who later sends back a bill. */
class Departureproduct extends Model
{
    use Auditable, BelongsToBranch, BelongsToCompany, SoftDeletes;

    protected $table = 'departureproducts';

    protected $guarded = [];

    protected $casts = ['departure_date' => 'date', 'expected_arrival_date' => 'date'];

    public function seller()
    {
        return $this->belongsTo(SellerUser::class, 'seller_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function location()
    {
        return $this->belongsTo(StorageLocation::class, 'storage_location_id');
    }

    public function arrival()
    {
        return $this->hasOne(ArrivalProduct::class, 'departure_id');
    }

    public function fishes()
    {
        return $this->hasMany(DepartureAndArrivalFish::class, 'departure_id');
    }

    public function dispatchItems()
    {
        return $this->fishes()->whereNotNull('departure_fish_id');
    }

    public function billItems()
    {
        return $this->fishes()->whereNotNull('arrival_fish_id');
    }

    public function getDueAttribute(): float
    {
        return round($this->net_amount - $this->paid_amount, 2);
    }
}

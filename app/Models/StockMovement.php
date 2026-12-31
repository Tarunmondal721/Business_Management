<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use BelongsToCompany;

    protected $guarded = [];
    protected $casts = ["moved_on" => "date"];

    public function lot() { return $this->belongsTo(StockLot::class, "stock_lot_id"); }
}

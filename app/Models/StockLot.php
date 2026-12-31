<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class StockLot extends Model
{
    use BelongsToCompany;

    protected $guarded = [];
    protected $casts = ["received_on" => "date", "expires_on" => "date"];

    public function fish() { return $this->belongsTo(Fish::class); }
    public function location() { return $this->belongsTo(StorageLocation::class, "storage_location_id"); }
}

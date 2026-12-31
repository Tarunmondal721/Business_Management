<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use BelongsToCompany, BelongsToBranch, Auditable;

    protected $guarded = [];
    protected $casts = ["adjusted_on" => "date"];

    public function fish() { return $this->belongsTo(Fish::class); }
    public function location() { return $this->belongsTo(StorageLocation::class, "storage_location_id"); }
}

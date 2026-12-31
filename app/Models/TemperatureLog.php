<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class TemperatureLog extends Model
{
    use BelongsToCompany;

    protected $guarded = [];
    protected $casts = ["recorded_at" => "datetime"];

    public function location() { return $this->belongsTo(StorageLocation::class, "storage_location_id"); }
}

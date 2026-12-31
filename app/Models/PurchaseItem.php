<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $guarded = [];

    public function fish() { return $this->belongsTo(Fish::class); }
    public function location() { return $this->belongsTo(StorageLocation::class, "storage_location_id"); }
}

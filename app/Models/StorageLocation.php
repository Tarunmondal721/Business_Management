<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class StorageLocation extends Model
{
    use BelongsToCompany, BelongsToBranch, Auditable;

    protected $guarded = [];

    public function scopeActive($q)
    {
        return $q->where('status', 1);
    }

    public function lots() { return $this->hasMany(StockLot::class); }
    public function temperatureLogs() { return $this->hasMany(TemperatureLog::class); }
    public function latestTemperature() { return $this->hasOne(TemperatureLog::class)->latestOfMany('recorded_at'); }
}

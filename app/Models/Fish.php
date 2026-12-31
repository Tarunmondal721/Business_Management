<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Fish extends Model
{
    use BelongsToCompany, Auditable;

    protected $table = 'fishs';
    protected $guarded = [];

    public function scopeActive($q)
    {
        return $q->where('status', 1);
    }

    public function scopeGetByStatus($q) { return $q->active(); }
    public function lots() { return $this->hasMany(StockLot::class); }
}

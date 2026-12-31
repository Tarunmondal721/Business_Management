<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use BelongsToCompany, Auditable;

    protected $guarded = [];

    public function scopeActive($q)
    {
        return $q->where('status', 1);
    }
}

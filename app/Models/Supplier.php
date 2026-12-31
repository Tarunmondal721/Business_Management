<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use BelongsToCompany, Auditable;

    protected $guarded = [];
    protected $attributes = ['opening_balance' => 0];

    public function scopeActive($q)
    {
        return $q->where('status', 1);
    }
}

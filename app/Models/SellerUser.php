<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class SellerUser extends Model
{
    use BelongsToCompany, Auditable;

    protected $table = 'seller_users';
    protected $guarded = [];
    protected $attributes = ['opening_balance' => 0, 'commission_percent' => 0];

    public function scopeActive($q)
    {
        return $q->where('status', 1);
    }
}

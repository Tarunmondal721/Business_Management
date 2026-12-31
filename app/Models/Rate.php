<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Rate extends Model
{
    use BelongsToCompany, Auditable;

    protected $guarded = [];
    protected $casts = ["rate_date" => "date:Y-m-d"];

    public function fish() { return $this->belongsTo(Fish::class); }
}

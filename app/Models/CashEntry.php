<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class CashEntry extends Model
{
    use BelongsToCompany, BelongsToBranch, Auditable;

    protected $guarded = [];
    protected $casts = ["entry_date" => "date"];

    public function vehicle() { return $this->belongsTo(Vehicle::class); }
    public function employee() { return $this->belongsTo(Employee::class); }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use BelongsToCompany, BelongsToBranch, Auditable;

    protected $guarded = [];
    protected $casts = ["doc_date" => "date", "due_date" => "date"];

    public function items() { return $this->hasMany(PurchaseItem::class); }
    public function party() { return $this->belongsTo(Supplier::class, "supplier_id"); }
    public function getDueAttribute(): float { return round($this->total - $this->paid_amount, 2); }
}

<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use BelongsToCompany, Auditable;

    protected $guarded = [];
}

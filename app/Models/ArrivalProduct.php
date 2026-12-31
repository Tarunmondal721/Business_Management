<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ArrivalProduct extends Model
{
    use BelongsToCompany, SoftDeletes;

    protected $table = 'arrivalproducts';

    protected $guarded = [];

    protected $casts = ['arrival_date' => 'date', 'billing_date' => 'date'];

    public function departure()
    {
        return $this->belongsTo(Departureproduct::class, 'departure_id');
    }

    /** @return string[] stored file names of the agent's bill */
    public function files(): array
    {
        return array_values(array_filter((array) json_decode((string) $this->attachment, true)));
    }
}

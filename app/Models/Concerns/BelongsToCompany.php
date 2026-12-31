<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            if ($id = Tenant::id()) {
                $query->where($query->getModel()->getTable().'.company_id', $id);
            }
        });

        static::creating(function ($model) {
            $model->company_id ??= Tenant::id();
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}

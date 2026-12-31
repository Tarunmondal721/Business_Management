<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

/** Users pinned to a branch only see that branch's records. */
trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            if ($id = Tenant::branchId()) {
                $query->where($query->getModel()->getTable().'.branch_id', $id);
            }
        });

        static::creating(function ($model) {
            $model->branch_id ??= auth()->user()?->branch_id
                ?? Branch::orderByDesc('is_main')->value('id');
        });
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}

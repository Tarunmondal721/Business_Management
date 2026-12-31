<?php

namespace App\Models;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role as SpatieRole;

/** Roles belong to one company. */
class Role extends SpatieRole
{
    protected static function booted(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            if ($id = Tenant::id()) {
                $query->where('roles.company_id', $id);
            }
        });
    }
}

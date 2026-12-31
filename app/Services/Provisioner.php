<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Role;
use App\Models\StorageLocation;
use App\Models\User;
use App\Support\Modules;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Sets up permissions, roles and new tenant companies. */
class Provisioner
{
    public function syncPermissions(): void
    {
        foreach (Modules::allPermissions() as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Creates the missing default roles. Roles a company already has are never overwritten. */
    public function roles(int $companyId): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($companyId);
        foreach (Modules::defaultRoles() as $name => $permissions) {
            $role = Role::withoutGlobalScope('company')->where('company_id', $companyId)->where('name', $name)->first();
            if (! $role) {
                $role = Role::withoutGlobalScope('company')->getModel()->newQuery()->withoutGlobalScopes()->create([
                    'company_id' => $companyId, 'name' => $name, 'guard_name' => 'web', 'status' => 1,
                ]);
                $role->syncPermissions($permissions);
            } elseif ($name === 'admin') {
                $role->syncPermissions($permissions);
            }
        }
    }

    /** @param array{name:string, email:string, password:string, phone?:string} $owner */
    public function company(array $company, array $owner): Company
    {
        return DB::transaction(function () use ($company, $owner) {
            $previous = Tenant::id();
            $record = Company::create($company);
            Tenant::set($record->id);
            try {
                $branch = Branch::create(['name' => 'Main Branch', 'code' => 'MAIN', 'is_main' => true]);
                StorageLocation::create(['name' => 'Ice Room', 'type' => 'ice', 'branch_id' => $branch->id]);
                $this->roles($record->id);

                $role = Role::where('name', 'admin')->firstOrFail();
                $user = User::create($owner + ['company_id' => $record->id, 'status' => 1, 'role_id' => $role->id, 'role_name' => 'admin']);
                $user->assignRole($role);
            } finally {
                Tenant::set($previous);
                Tenant::flush();
                app(PermissionRegistrar::class)->setPermissionsTeamId($previous);
            }

            return $record;
        });
    }
}

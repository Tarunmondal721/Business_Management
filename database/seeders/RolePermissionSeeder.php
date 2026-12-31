<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\Provisioner;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    /** Safe to run repeatedly: existing users and passwords are never touched. */
    public function run(): void
    {
        $provisioner = app(Provisioner::class);
        $provisioner->syncPermissions();

        $companyId = DB::table('companies')->value('id');
        $provisioner->roles($companyId);

        if (User::exists()) {
            Tenant::set(null);

            return;
        }

        Tenant::set($companyId);
        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
        $role = Role::where('name', 'admin')->firstOrFail();
        $admin = User::create([
            'name' => 'Super Admin', 'email' => env('SEED_ADMIN_EMAIL', 'admin@example.com'), 'password' => $password,
            'phone' => '0000000000', 'status' => 1, 'company_id' => $companyId, 'role_id' => $role->id, 'role_name' => 'admin',
        ]);
        $admin->forceFill(['is_super_admin' => true])->save();
        $admin->assignRole($role);
        Tenant::set(null);

        $this->command?->warn("Administrator created: {$admin->email} / {$password}  (change this password after signing in)");
    }
}

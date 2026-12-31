<?php

use App\Services\Provisioner;
use App\Support\Tenant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $provisioner = app(Provisioner::class);
        $provisioner->syncPermissions();
        foreach (DB::table('companies')->pluck('id') as $id) {
            $provisioner->roles($id);
        }
        Tenant::set(null);
    }

    public function down(): void {}
};

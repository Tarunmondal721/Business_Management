<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-company / multi-branch foundation. Existing rows are assigned to company #1.
 */
return new class extends Migration
{
    private const TENANT_TABLES = ['users', 'fishs', 'buyer_users', 'seller_users', 'departureproducts', 'arrivalproducts', 'departure_arrival_fishs'];

    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('max_users')->nullable();
            $table->unsignedInteger('max_branches')->nullable();
            $table->json('modules')->nullable();
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('tax_number')->nullable();
            $table->string('logo')->nullable();
            $table->string('currency_symbol', 8)->default('₹');
            $table->json('settings')->nullable();
            $table->json('modules')->nullable();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subscription_status')->default('active');
            $table->date('subscription_ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 20)->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_main')->default(false);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        $now = now();
        $companyId = DB::table('companies')->insertGetId([
            'name' => config('app.name', 'My Fishing Business'),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('branches')->insert([
            'company_id' => $companyId, 'name' => 'Main Branch', 'code' => 'MAIN',
            'is_main' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);

        foreach (self::TENANT_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('company_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });
            DB::table($name)->update(['company_id' => $companyId]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('company_id')->constrained()->nullOnDelete();
            $table->boolean('is_super_admin')->default(false)->after('branch_id');
        });
        // The original owner also administers the SaaS platform.
        DB::table('users')->where('role_id', 1)->update(['is_super_admin' => true]);

        $this->scopeRolesToCompany($companyId);

        // Email addresses of contacts only need to be unique inside one company.
        foreach (['buyer_users', 'seller_users'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['email']);
                $table->unique(['company_id', 'email']);
            });
        }

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event', 20);
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    /**
     * Spatie "teams" mode. A fresh install already gets these columns from the original
     * permission migration; an existing install needs them added.
     */
    private function scopeRolesToCompany(int $companyId): void
    {
        if (! Schema::hasColumn('roles', 'company_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id')->index();
                $table->dropUnique(['name', 'guard_name']);
                $table->unique(['company_id', 'name', 'guard_name']);
            });

            foreach (['model_has_roles' => 'role_id', 'model_has_permissions' => 'permission_id'] as $name => $pivot) {
                $rows = DB::table($name)->get()->map(fn ($row) => [...(array) $row, 'company_id' => $companyId])->all();

                Schema::drop($name);
                Schema::create($name, function (Blueprint $table) use ($name, $pivot) {
                    $table->unsignedBigInteger('company_id')->index();
                    $table->unsignedBigInteger($pivot);
                    $table->string('model_type');
                    $table->unsignedBigInteger('model_id');
                    $table->index(['model_id', 'model_type']);
                    $table->foreign($pivot)->references('id')->on($pivot === 'role_id' ? 'roles' : 'permissions')->cascadeOnDelete();
                    $table->primary(['company_id', $pivot, 'model_id', 'model_type'], $name.'_primary');
                });
                DB::table($name)->insert($rows);
            }
        }

        if (! Schema::hasColumn('roles', 'status')) {
            Schema::table('roles', fn (Blueprint $table) => $table->boolean('status')->default(true));
        }
        DB::table('roles')->whereNull('company_id')->update(['company_id' => $companyId]);
    }

    public function down(): void
    {
        throw new RuntimeException('Restore from a database backup instead of rolling back the tenancy upgrade.');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $company = fn (Blueprint $t) => $t->foreignId('company_id')->constrained()->cascadeOnDelete();
        $branch = fn (Blueprint $t) => $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();

        // ---- masters ----
        Schema::table('fishs', function (Blueprint $t) {
            $t->string('local_name')->nullable()->after('name');
            $t->string('category')->nullable()->after('local_name');
            $t->decimal('low_stock_kg', 12, 2)->default(0)->after('category');
            $t->unsignedSmallInteger('shelf_life_days')->nullable()->after('low_stock_kg');
        });

        foreach (['buyer_users', 'seller_users'] as $name) {
            Schema::table($name, function (Blueprint $t) {
                $t->decimal('opening_balance', 14, 2)->default(0);
            });
        }
        Schema::table('buyer_users', fn (Blueprint $t) => $t->decimal('credit_limit', 14, 2)->default(0));
        Schema::table('seller_users', fn (Blueprint $t) => $t->decimal('commission_percent', 5, 2)->default(0));

        Schema::create('suppliers', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('type')->nullable();
            $t->string('address', 500)->nullable();
            $t->decimal('opening_balance', 14, 2)->default(0);
            $t->boolean('status')->default(true);
            $t->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('number', 40);
            $t->string('type')->nullable();
            $t->string('driver_name')->nullable();
            $t->string('driver_phone', 20)->nullable();
            $t->boolean('status')->default(true);
            $t->timestamps();
        });

        Schema::create('storage_locations', function (Blueprint $t) use ($company, $branch) {
            $t->id();
            $company($t);
            $branch($t);
            $t->string('name');
            $t->string('type')->default('ice');
            $t->decimal('capacity_kg', 12, 2)->nullable();
            $t->decimal('min_temp', 5, 1)->nullable();
            $t->decimal('max_temp', 5, 1)->nullable();
            $t->boolean('status')->default(true);
            $t->timestamps();
        });
        foreach (DB::table('branches')->get() as $b) {
            DB::table('storage_locations')->insert([
                'company_id' => $b->company_id, 'branch_id' => $b->id, 'name' => 'Ice Room', 'type' => 'ice',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Schema::create('temperature_logs', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('storage_location_id')->constrained()->cascadeOnDelete();
            $t->decimal('temperature', 5, 1);
            $t->dateTime('recorded_at');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('rates', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('fish_id')->constrained('fishs')->cascadeOnDelete();
            $t->date('rate_date');
            $t->decimal('purchase_rate', 10, 2)->default(0);
            $t->decimal('sale_rate', 10, 2)->default(0);
            $t->timestamps();
            $t->unique(['company_id', 'fish_id', 'rate_date']);
        });

        Schema::create('employees', function (Blueprint $t) use ($company, $branch) {
            $t->id();
            $company($t);
            $branch($t);
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->string('designation')->nullable();
            $t->string('salary_type', 10)->default('monthly');
            $t->decimal('salary', 12, 2)->default(0);
            $t->date('joined_on')->nullable();
            $t->boolean('status')->default(true);
            $t->timestamps();
        });

        Schema::create('attendances', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->date('work_date');
            $t->string('status', 10);
            $t->timestamps();
            $t->unique(['employee_id', 'work_date']);
        });

        Schema::create('sequences', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->string('key', 20);
            $t->unsignedBigInteger('last_number')->default(0);
            $t->unique(['company_id', 'key']);
        });

        // ---- purchases & sales ----
        foreach (['purchases' => ['suppliers', 'supplier_id'], 'sales' => ['buyer_users', 'buyer_id']] as $name => [$partyTable, $partyKey]) {
            Schema::create($name, function (Blueprint $t) use ($company, $branch, $partyTable, $partyKey, $name) {
                $t->id();
                $company($t);
                $branch($t);
                $t->string('number', 30);
                $t->foreignId($partyKey)->constrained($partyTable);
                $t->date('doc_date');
                $t->date('due_date')->nullable();
                $t->string('status', 12)->default('order'); // order | completed | cancelled
                $t->decimal('subtotal', 14, 2)->default(0);
                $t->decimal('discount', 14, 2)->default(0);
                $t->decimal('other_charges', 14, 2)->default(0);
                $t->decimal('total', 14, 2)->default(0);
                $t->decimal('paid_amount', 14, 2)->default(0);
                if ($name === 'sales') {
                    $t->decimal('cost_amount', 14, 2)->default(0);
                    $t->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
                    $t->string('delivery_status', 12)->nullable(); // pending | dispatched | delivered
                    $t->string('delivery_address', 500)->nullable();
                }
                $t->text('notes')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->timestamps();
                $t->unique(['company_id', 'number']);
                $t->index(['company_id', 'doc_date']);
            });
        }

        foreach (['purchase_items' => 'purchase_id', 'sale_items' => 'sale_id'] as $name => $parent) {
            Schema::create($name, function (Blueprint $t) use ($name, $parent) {
                $t->id();
                $t->foreignId($parent)->constrained()->cascadeOnDelete();
                $t->foreignId('fish_id')->constrained('fishs');
                $t->foreignId('storage_location_id')->nullable()->constrained()->nullOnDelete();
                $t->decimal('weight_kg', 12, 2);
                $t->decimal('rate', 10, 2);
                $t->decimal('amount', 14, 2);
                if ($name === 'purchase_items') {
                    $t->string('grade', 2)->nullable();
                } else {
                    $t->decimal('cost_amount', 14, 2)->default(0);
                }
                $t->timestamps();
            });
        }

        // ---- inventory ----
        Schema::create('stock_lots', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('fish_id')->constrained('fishs');
            $t->foreignId('storage_location_id')->constrained();
            $t->date('received_on');
            $t->date('expires_on')->nullable();
            $t->decimal('qty_in', 12, 2);
            $t->decimal('qty_remaining', 12, 2);
            $t->decimal('unit_cost', 10, 2)->default(0);
            $t->string('source_type', 30);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'fish_id', 'storage_location_id']);
            $t->index(['source_type', 'source_id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) use ($company) {
            $t->id();
            $company($t);
            $t->foreignId('stock_lot_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 12, 2); // + in, - out
            $t->string('source_type', 30);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->date('moved_on');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index(['source_type', 'source_id']);
        });

        Schema::create('stock_adjustments', function (Blueprint $t) use ($company, $branch) {
            $t->id();
            $company($t);
            $branch($t);
            $t->string('type', 20); // opening | wastage | damage | quality_reject | correction
            $t->foreignId('fish_id')->constrained('fishs');
            $t->foreignId('storage_location_id')->constrained();
            $t->date('adjusted_on');
            $t->decimal('qty', 12, 2); // signed
            $t->decimal('value', 14, 2)->default(0);
            $t->string('reason', 500)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        // ---- money ----
        Schema::create('payments', function (Blueprint $t) use ($company, $branch) {
            $t->id();
            $company($t);
            $branch($t);
            $t->string('number', 30);
            $t->string('party_type', 10); // supplier | buyer | seller
            $t->unsignedBigInteger('party_id');
            $t->string('direction', 3); // in | out
            $t->decimal('amount', 14, 2);
            $t->date('paid_on');
            $t->string('method', 20);
            $t->string('reference')->nullable();
            $t->unsignedBigInteger('target_id')->nullable(); // specific bill being settled
            $t->string('notes', 500)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'number']);
            $t->index(['company_id', 'party_type', 'party_id']);
        });

        Schema::create('cash_entries', function (Blueprint $t) use ($company, $branch) {
            $t->id();
            $company($t);
            $branch($t);
            $t->string('type', 10); // expense | income
            $t->string('category', 60);
            $t->decimal('amount', 14, 2);
            $t->date('entry_date');
            $t->string('method', 20);
            $t->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $t->string('notes', 500)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'entry_date']);
        });

        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->char('token_hash', 64)->unique();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        $this->upgradeConsignments($branch);
    }

    /** Existing consignment ("selling") tables are extended in place. */
    private function upgradeConsignments(Closure $branch): void
    {
        // Blank strings cannot be converted to DATE.
        foreach (['departureproducts' => ['departure_date', 'expected_arrival_date'], 'arrivalproducts' => ['arrival_date', 'billing_date']] as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->where($column, '')->update([$column => null]);
            }
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $column) {
                    $t->date($column)->nullable()->change();
                }
            });
        }

        Schema::table('departureproducts', function (Blueprint $t) use ($branch) {
            $branch($t);
            $t->string('number', 30)->nullable()->after('id');
            $t->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('storage_location_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 12)->default('dispatched'); // dispatched | arrived | settled | cancelled
            $t->decimal('gross_amount', 14, 2)->default(0);
            $t->decimal('commission_percent', 5, 2)->default(0);
            $t->decimal('commission_amount', 14, 2)->default(0);
            $t->decimal('other_deductions', 14, 2)->default(0);
            $t->decimal('net_amount', 14, 2)->default(0);
            $t->decimal('paid_amount', 14, 2)->default(0);
            $t->decimal('cost_amount', 14, 2)->default(0);
            $t->text('notes')->nullable();
            $t->index(['company_id', 'departure_date']);
        });

        $mainBranch = DB::table('branches')->where('is_main', true)->value('id');
        foreach (DB::table('departureproducts')->orderBy('id')->get() as $row) {
            $gross = (float) DB::table('departure_arrival_fishs')->where('departure_id', $row->id)
                ->whereNull('deleted_at')->whereNotNull('arrival_fish_id')->sum('bill_total_price');
            $arrival = DB::table('arrivalproducts')->where('departure_id', $row->id)->whereNull('deleted_at')->first();

            DB::table('departureproducts')->where('id', $row->id)->update([
                'number' => 'CN-'.str_pad((string) $row->id, 5, '0', STR_PAD_LEFT),
                'branch_id' => $mainBranch,
                'gross_amount' => $gross,
                'net_amount' => $gross,
                'status' => $gross > 0 ? 'settled' : ($arrival?->arrival_date ? 'arrived' : 'dispatched'),
            ]);
        }

        $last = (int) DB::table('departureproducts')->max('id');
        if ($last) {
            DB::table('sequences')->insert(['company_id' => DB::table('companies')->value('id'), 'key' => 'CN', 'last_number' => $last]);
        }

        // Bills were publicly downloadable; move them to the private disk.
        foreach (Storage::disk('public')->files('bill/attachment') as $file) {
            Storage::disk('local')->put($file, Storage::disk('public')->get($file));
            Storage::disk('public')->delete($file);
        }

        // Several bill files do not fit in one VARCHAR(255).
        Schema::table('arrivalproducts', fn (Blueprint $t) => $t->text('attachment')->nullable()->change());
    }

    public function down(): void
    {
        throw new RuntimeException('Restore from a database backup instead of rolling back the business upgrade.');
    }
};

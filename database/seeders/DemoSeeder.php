<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\CashEntry;
use App\Models\Employee;
use App\Models\Fish;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Rate;
use App\Models\SellerUser;
use App\Models\StockAdjustment;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Accounts;
use App\Services\ConsignmentService;
use App\Services\Provisioner;
use App\Services\Sequence;
use App\Services\StockService;
use App\Services\TradeService;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Easy-to-follow practice data, kept in its own "Demo Fish Traders" company so real records are never touched.
 * Run with: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /** Practice login for the demo company only. */
    public const EMAIL = 'demo@fishing.test';

    public const PASSWORD = 'Demo@12345';

    public function run(): void
    {
        if (app()->isProduction() || User::withoutGlobalScopes()->where('email', self::EMAIL)->exists()) {
            $this->command?->warn('Demo data skipped: already loaded, or this is a production server.');

            return;
        }

        DB::transaction(function () {
            $company = app(Provisioner::class)->company(
                ['name' => 'Demo Fish Traders', 'modules' => ['purchase', 'selling', 'inventory', 'vehicle', 'employee']],
                ['name' => 'Demo Owner', 'email' => self::EMAIL, 'password' => bcrypt(self::PASSWORD)],
            );

            Auth::setUser(User::withoutGlobalScopes()->where('email', self::EMAIL)->firstOrFail());
            Tenant::set($company->id);
            try {
                $this->records();
            } finally {
                Tenant::set(null);
                Tenant::flush();
                Auth::forgetUser();
            }
        });
    }

    private function records(): void
    {
        $day = fn (int $ago) => today()->subDays($ago)->toDateString();
        $ice = StorageLocation::firstOrFail();

        // Three fish with round prices.
        [$rohu, $katla, $hilsa] = array_map(
            fn (string $name) => Fish::create(['name' => $name, 'status' => 1, 'low_stock_kg' => 20]),
            ['Rohu', 'Katla', 'Hilsa'],
        );
        foreach ([[$rohu, 100, 160], [$katla, 150, 220], [$hilsa, 600, 850]] as [$fish, $buy, $sell]) {
            Rate::create(['fish_id' => $fish->id, 'rate_date' => $day(0), 'purchase_rate' => $buy, 'sale_rate' => $sell]);
        }

        $supplier = Supplier::create(['name' => 'Ram Fisherman', 'phone' => '9000000001']);
        $kolkata = SellerUser::create(['name' => 'Kolkata Market Agent', 'commission_percent' => 10, 'status' => 1]);
        $siliguri = SellerUser::create(['name' => 'Siliguri Market Agent', 'commission_percent' => 5, 'status' => 1]);
        $vehicle = Vehicle::create(['number' => 'WB-00-DEMO', 'driver_name' => 'Shyam (driver)']);
        $employee = Employee::create(['name' => 'Mohan (packer)', 'designation' => 'Packer', 'salary' => 9000, 'joined_on' => $day(60)]);

        // Ten days of attendance: 2 absent and 1 half day, so the Salary page shows a deduction.
        foreach (range(9, 0) as $ago) {
            Attendance::create(['employee_id' => $employee->id, 'work_date' => $day($ago),
                'status' => match ($ago) { 7, 3 => 'absent', 2 => 'half', default => 'present' }]);
        }

        // A daily-wage worker: 8 full days and 1 half day at Rs 400, with a Rs 1,000 advance.
        $loader = Employee::create(['name' => 'Raju (loader)', 'designation' => 'Loader', 'salary_type' => 'daily', 'salary' => 400, 'joined_on' => $day(60)]);
        foreach (range(9, 0) as $ago) {
            Attendance::create(['employee_id' => $loader->id, 'work_date' => $day($ago),
                'status' => match ($ago) { 6 => 'absent', 4 => 'half', default => 'present' }]);
        }
        CashEntry::create(['type' => 'expense', 'category' => 'Salary', 'amount' => 1000, 'entry_date' => $day(4), 'method' => 'cash', 'employee_id' => $loader->id]);

        // Step 1: buy 200 kg Rohu and 100 kg Katla = Rs 35,000. Pay Rs 30,000 now.
        app(TradeService::class)->save(Purchase::class, null, [
            'supplier_id' => $supplier->id, 'doc_date' => $day(10), 'status' => 'completed',
        ], [
            ['fish_id' => $rohu->id, 'storage_location_id' => $ice->id, 'weight_kg' => 200, 'rate' => 100],
            ['fish_id' => $katla->id, 'storage_location_id' => $ice->id, 'weight_kg' => 100, 'rate' => 150],
        ]);
        $this->pay('supplier', $supplier->id, 'out', 30000, $day(9));

        // Step 2: three sales through agents: two billed, one still waiting for the bill.
        $this->sale($kolkata, $vehicle, $ice, $rohu, bags: 2, kg: 50, sent: $day(8), billed: $day(6), billKg: 49, price: 160, deductions: 112);
        $this->pay('seller', $kolkata->id, 'in', 10000, $day(5));

        $this->sale($siliguri, $vehicle, $ice, $katla, bags: 2, kg: 40, sent: $day(5), billed: $day(3), billKg: 40, price: 220, deductions: 220);
        $this->pay('seller', $siliguri->id, 'in', 16500, $day(2));

        $this->sale($kolkata, $vehicle, $ice, $rohu, bags: 1, kg: 50, sent: $day(1));

        // Step 3: daily expenses, and 5 kg of spoiled Rohu.
        CashEntry::create(['type' => 'expense', 'category' => 'Ice', 'amount' => 500, 'entry_date' => $day(8), 'method' => 'cash']);
        CashEntry::create(['type' => 'expense', 'category' => 'Labour', 'amount' => 800, 'entry_date' => $day(5), 'method' => 'cash', 'employee_id' => $employee->id]);

        $spoiled = StockAdjustment::create([
            'type' => 'wastage', 'fish_id' => $rohu->id, 'storage_location_id' => $ice->id, 'adjusted_on' => $day(1),
            'qty' => -5, 'reason' => 'Fish spoiled', 'branch_id' => $ice->branch_id, 'created_by' => Auth::id(),
        ]);
        $spoiled->update(['value' => -app(StockService::class)->issue($rohu->id, $ice->id, 5, $day(1), 'adjustment', $spoiled->id)]);
    }

    /** One load of bags sent to an agent; give $billed to add the agent's bill. */
    private function sale(SellerUser $agent, Vehicle $vehicle, StorageLocation $from, Fish $fish, int $bags, float $kg,
        string $sent, ?string $billed = null, float $billKg = 0, float $price = 0, float $deductions = 0): void
    {
        app(ConsignmentService::class)->save(null, [
            'seller_id' => $agent->id, 'departure_date' => $sent, 'bag_name' => 'DEMO', 'total_quantity' => $bags,
            'weight_per_bag' => $kg, 'booking_cost_per_bag' => 150, 'vehicle_id' => $vehicle->id,
            'storage_location_id' => $from->id, 'commission_percent' => $agent->commission_percent,
            'other_deductions' => $deductions,
        ], [['fish_id' => $fish->id, 'quantity' => $bags, 'weight' => $kg]],
            $billed ? [['fish_id' => $fish->id, 'quantity' => $bags, 'weight' => $billKg, 'price' => $price]] : [],
            ['arrival_date' => $billed, 'billing_date' => $billed],
        );
    }

    private function pay(string $type, int $partyId, string $direction, float $amount, string $date): void
    {
        Payment::create([
            'number' => Sequence::next($direction === 'in' ? 'RC' : 'PV'), 'party_type' => $type, 'party_id' => $partyId,
            'direction' => $direction, 'amount' => $amount, 'paid_on' => $date, 'method' => 'cash', 'created_by' => Auth::id(),
        ]);
        app(Accounts::class)->reallocate($type, $partyId);
    }
}

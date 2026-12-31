<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CashEntry;
use App\Models\Employee;
use App\Models\BuyerUser;
use App\Models\Departureproduct;
use App\Models\Fish;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SellerUser;
use App\Models\StockLot;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Services\Accounts;
use App\Services\Reports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Fish $fish;

    private Supplier $supplier;

    private BuyerUser $buyer;

    private SellerUser $agent;

    private StorageLocation $ice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedOwner();
        $this->actingAs($this->owner);
        $this->fish = Fish::create(['name' => 'Rohu', 'low_stock_kg' => 10, 'shelf_life_days' => 3]);
        $this->supplier = Supplier::create(['name' => 'Boat One']);
        $this->buyer = BuyerUser::create(['name' => 'Hotel Sea', 'buyer_code' => 'B1', 'phone' => '9000000000', 'type' => 'hotel', 'opening_balance' => 100]);
        $this->agent = SellerUser::create(['name' => 'Howrah Agent', 'phone' => '9000000001', 'commission_percent' => 5]);
        $this->ice = StorageLocation::firstOrFail();
    }

    private function purchase(float $kg, float $rate, array $extra = []): Purchase
    {
        $this->post(route('admin.purchase.store'), [
            'supplier_id' => $this->supplier->id, 'doc_date' => today()->toDateString(), 'status' => 'completed',
            'items' => [['fish_id' => $this->fish->id, 'storage_location_id' => $this->ice->id, 'weight_kg' => $kg, 'rate' => $rate]],
        ] + $extra)->assertSessionHasNoErrors()->assertRedirect();

        return Purchase::latest('id')->first();
    }

    private function sale(float $kg, float $rate, array $extra = [])
    {
        return $this->post(route('admin.sale.store'), [
            'buyer_id' => $this->buyer->id, 'doc_date' => today()->toDateString(), 'status' => 'completed',
            'items' => [['fish_id' => $this->fish->id, 'storage_location_id' => $this->ice->id, 'weight_kg' => $kg, 'rate' => $rate]],
        ] + $extra);
    }

    private function pay(string $type, int $party, float $amount, string $direction, array $extra = []): void
    {
        $this->post(route('admin.payment.store'), [
            'party_type' => $type, 'party_id' => $party, 'amount' => $amount, 'direction' => $direction,
            'paid_on' => today()->toDateString(), 'method' => 'cash',
        ] + $extra)->assertSessionHasNoErrors();
    }

    private function stock(): float
    {
        return (float) StockLot::sum('qty_remaining');
    }

    public function test_purchase_sale_stock_and_balances_stay_consistent(): void
    {
        $first = $this->purchase(100, 100, ['other_charges' => 500]);   // landed cost 105/kg
        $this->purchase(50, 120);
        $this->assertSame(150.0, $this->stock());
        $this->assertSame(16500.0, app(Accounts::class)->balance('supplier', $this->supplier->id));

        // FIFO: 100 kg @105 then 20 kg @120.
        $this->sale(120, 200)->assertSessionHasNoErrors();
        $sale = Sale::first();
        $this->assertSame(30.0, $this->stock());
        $this->assertEquals(12900, $sale->cost_amount);
        $this->assertEquals(24100, app(Accounts::class)->balance('buyer', $this->buyer->id));

        // Cannot oversell, and nothing changes when it fails.
        $this->sale(31, 200)->assertSessionHasErrors('stock');
        $this->assertSame(30.0, $this->stock());
        $this->assertSame(1, Sale::count());

        // Payment clears the opening balance first, then the bill.
        $this->pay('buyer', $this->buyer->id, 1100, 'in');
        $this->assertEquals(1000, $sale->fresh()->paid_amount);

        // A purchase whose stock has been sold cannot be cancelled.
        $this->delete(route('admin.purchase.destroy', $first->id))->assertSessionHasErrors('stock');
        $this->assertSame('completed', $first->fresh()->status);

        $this->delete(route('admin.sale.destroy', $sale->id))->assertSessionHasNoErrors();
        $this->assertSame(150.0, $this->stock());
        $this->assertEquals(-1000, app(Accounts::class)->balance('buyer', $this->buyer->id));
    }

    public function test_orders_do_not_move_stock_until_completed_and_advances_apply(): void
    {
        $this->post(route('admin.purchase.store'), [
            'supplier_id' => $this->supplier->id, 'doc_date' => today()->toDateString(), 'status' => 'order',
            'items' => [['fish_id' => $this->fish->id, 'storage_location_id' => $this->ice->id, 'weight_kg' => 10, 'rate' => 50]],
        ])->assertSessionHasNoErrors();
        $order = Purchase::first();
        $this->assertSame(0.0, $this->stock());
        $this->pay('supplier', $this->supplier->id, 200, 'out');

        $this->put(route('admin.purchase.update', $order->id), [
            'supplier_id' => $this->supplier->id, 'doc_date' => today()->toDateString(), 'status' => 'completed',
            'items' => [['fish_id' => $this->fish->id, 'storage_location_id' => $this->ice->id, 'weight_kg' => 10, 'rate' => 50]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(10.0, $this->stock());
        $this->assertEquals(200, $order->fresh()->paid_amount);
    }

    public function test_notes_can_be_corrected_after_stock_is_sold(): void
    {
        $purchase = $this->purchase(10, 10);
        $this->sale(4, 100)->assertSessionHasNoErrors();
        $body = ['supplier_id' => $this->supplier->id, 'doc_date' => today()->toDateString(), 'status' => 'completed', 'notes' => 'checked',
            'items' => [['fish_id' => $this->fish->id, 'storage_location_id' => $this->ice->id, 'weight_kg' => 10, 'rate' => 10]]];
        $this->put(route('admin.purchase.update', $purchase->id), $body)->assertSessionHasNoErrors();
        $this->assertSame('checked', $purchase->fresh()->notes);
        $this->assertSame(6.0, $this->stock());

        $body['items'][0]['weight_kg'] = 20;
        $this->put(route('admin.purchase.update', $purchase->id), $body)->assertSessionHasErrors('stock');

        $sale = Sale::first();
        $this->put(route('admin.sale.update', $sale->id), ['buyer_id' => $this->buyer->id, 'doc_date' => today()->toDateString(), 'status' => 'completed', 'notes' => 'x',
            'items' => [['fish_id' => $this->fish->id, 'storage_location_id' => $this->ice->id, 'weight_kg' => 4, 'rate' => 110]]])->assertSessionHasNoErrors();
        $this->assertEquals(40, $sale->fresh()->cost_amount);
        $this->assertEquals(440, $sale->fresh()->total);
        $this->assertSame(6.0, $this->stock());
    }

    public function test_credit_limit_is_enforced(): void
    {
        $this->purchase(10, 10);
        $this->buyer->update(['credit_limit' => 500]);
        $this->sale(5, 100)->assertSessionHasErrors('buyer_id');
        $this->sale(4, 100)->assertSessionHasNoErrors();
    }

    public function test_without_direct_sales_the_agent_flow_is_called_sales(): void
    {
        $this->owner->company->update(['modules' => ['purchase', 'selling', 'inventory', 'vehicle', 'employee']]);

        $this->get(route('admin.selling.index'))->assertOk()->assertSee('New sale')->assertDontSee('Consignment');
        $this->get(route('admin.selling.create'))->assertOk()->assertSee('Save sale');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Sales awaiting bill')->assertDontSee('Consignment');
        $this->get(route('admin.report.index'))->assertOk()->assertSee('Sales Profitability')->assertDontSee('Sales Register');
        $this->get(route('admin.report.show', 'consignments'))->assertOk()->assertDontSee('Consignment');
        $this->get(route('admin.report.show', 'profit-loss'))->assertOk()->assertDontSee('Direct sales');
        $this->get(route('admin.sale.index'))->assertNotFound();
    }

    public function test_salary_is_worked_out_from_attendance_and_payments(): void
    {
        $this->travelTo('2026-06-30');
        $monthly = Employee::create(['name' => 'Mohan', 'salary_type' => 'monthly', 'salary' => 9000]);
        $daily = Employee::create(['name' => 'Sita', 'salary_type' => 'daily', 'salary' => 400]);
        foreach (['2026-06-01' => 'absent', '2026-06-02' => 'half', '2026-06-03' => 'leave', '2026-06-04' => 'present'] as $date => $status) {
            Attendance::create(['employee_id' => $monthly->id, 'work_date' => $date, 'status' => $status]);
            Attendance::create(['employee_id' => $daily->id, 'work_date' => $date, 'status' => $status]);
        }
        CashEntry::create(['type' => 'expense', 'category' => 'Salary', 'amount' => 1000, 'entry_date' => '2026-06-10', 'method' => 'cash', 'employee_id' => $monthly->id]);

        $rows = $this->get(route('admin.salary'))->assertOk()->viewData('rows')->keyBy(fn ($r) => $r['employee']->name);

        // 9000 less 1.5 days of 300.
        $this->assertSame(8550.0, $rows['Mohan']['earned']);
        $this->assertSame(7550.0, $rows['Mohan']['due']);
        // 1.5 days worked at 400.
        $this->assertSame(600.0, $rows['Sita']['earned']);

        $joiner = new Employee(['salary_type' => 'monthly', 'salary' => 9000, 'joined_on' => '2026-06-16']);
        $this->assertSame(4500.0, $joiner->salaryFor(now()->startOfMonth(), [])['earned']);
    }

    public function test_consignment_from_dispatch_to_settlement(): void
    {
        Storage::fake('local');
        $this->purchase(100, 100);
        $dispatch = [
            'seller_id' => $this->agent->id, 'departure_date' => today()->toDateString(), 'bag_name' => 'RM', 'total_quantity' => 2,
            'weight_per_bag' => 40, 'booking_cost_per_bag' => 150, 'storage_location_id' => $this->ice->id, 'commission_percent' => 5,
            'dispatch' => [['fish_id' => $this->fish->id, 'quantity' => 2, 'weight' => 40]],
        ];
        $this->post(route('admin.selling.store'), $dispatch)->assertSessionHasNoErrors();
        $c = Departureproduct::first();
        $this->assertSame('dispatched', $c->status);
        $this->assertEquals(300, $c->total_booking_cost);
        $this->assertSame(20.0, $this->stock());
        $this->assertSame(0.0, app(Accounts::class)->balance('seller', $this->agent->id));

        $this->put(route('admin.selling.update', $c->id), $dispatch + [
            'arrival_date' => today()->toDateString(), 'billing_date' => today()->toDateString(), 'other_deductions' => 100,
            'bill' => [['fish_id' => $this->fish->id, 'quantity' => 2, 'weight' => 39, 'price' => 200]],
            'attachment' => [UploadedFile::fake()->create('bill.pdf', 20, 'application/pdf')],
        ])->assertSessionHasNoErrors();

        $c->refresh();
        $this->assertSame('settled', $c->status);
        $this->assertEquals(15600, $c->gross_amount);
        $this->assertEquals(780, $c->commission_amount);
        $this->assertEquals(14720, $c->net_amount);
        $this->assertEquals(8000, $c->cost_amount);
        $this->assertSame(20.0, $this->stock(), 'editing must not issue stock twice');
        $this->get(route('admin.selling.attachment', [$c->id, 0]))->assertOk();

        $this->pay('seller', $this->agent->id, 10000, 'in', ['target_id' => $c->id]);
        $this->assertEquals(4720, $c->fresh()->due);

        $this->post(route('admin.expense.store'), ['entry_date' => today()->toDateString(), 'type' => 'expense', 'category' => 'Ice', 'amount' => 250, 'method' => 'cash'])->assertSessionHasNoErrors();
        $pl = app(Reports::class)->profitAndLoss(today()->startOfMonth()->toDateString(), today()->toDateString());
        $this->assertEquals(15600, $pl['totalRevenue']);
        $this->assertEquals(15600 - 780 - 100 - 300 - 8000 - 250, $pl['profit']);

        $this->delete(route('admin.selling.destroy', $c->id))->assertSessionHasNoErrors();
        $this->assertSame(100.0, $this->stock());
        $this->assertEquals(-10000, app(Accounts::class)->balance('seller', $this->agent->id));
    }

    public function test_wastage_reduces_stock_and_profit(): void
    {
        $this->purchase(20, 100);
        $this->post(route('admin.inventory.adjustments.store'), [
            'type' => 'wastage', 'fish_id' => $this->fish->id, 'storage_location_id' => $this->ice->id,
            'adjusted_on' => today()->toDateString(), 'qty' => 5,
        ])->assertSessionHasNoErrors();

        $this->assertSame(15.0, $this->stock());
        $pl = app(Reports::class)->profitAndLoss(today()->toDateString(), today()->toDateString());
        $this->assertEquals(-500, $pl['profit']);
    }

    public function test_every_page_renders_with_data(): void
    {
        $purchase = $this->purchase(100, 100, ['due_date' => today()->toDateString()]);
        $this->sale(10, 200, ['delivery_status' => 'pending']);
        $this->post(route('admin.selling.store'), [
            'seller_id' => $this->agent->id, 'departure_date' => today()->subDays(10)->toDateString(), 'bag_name' => 'X', 'total_quantity' => 1,
            'weight_per_bag' => 10, 'booking_cost_per_bag' => 10, 'arrival_date' => today()->toDateString(), 'billing_date' => today()->toDateString(),
            'dispatch' => [['fish_id' => $this->fish->id, 'quantity' => 1, 'weight' => 10]],
            'bill' => [['fish_id' => $this->fish->id, 'quantity' => 1, 'weight' => 10, 'price' => 100]],
        ])->assertSessionHasNoErrors();
        $this->pay('buyer', $this->buyer->id, 50, 'in');
        $this->post(route('admin.rate.save'), ['date' => today()->toDateString(), 'rates' => [$this->fish->id => ['purchase' => 100, 'sale' => 150]]])->assertSessionHasNoErrors();
        $this->post(route('admin.employee.store'), ['name' => 'Ravi', 'salary_type' => 'daily', 'salary' => 500, 'status' => 1])->assertSessionHasNoErrors();
        $this->post(route('admin.attendance.save'), ['date' => today()->toDateString(), 'status' => [1 => 'present']])->assertSessionHasNoErrors();
        $this->post(route('admin.vehicle.store'), ['number' => 'WB01', 'status' => 1])->assertSessionHasNoErrors();
        $this->post(route('admin.expense.store'), ['entry_date' => today()->toDateString(), 'type' => 'income', 'category' => 'Other', 'amount' => 5, 'method' => 'upi'])->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.temperatures.store'), ['storage_location_id' => $this->ice->id, 'temperature' => 20, 'recorded_at' => now()->format('Y-m-d H:i')])->assertSessionHasNoErrors();
        $this->post(route('admin.inventory.adjustments.store'), ['type' => 'opening', 'fish_id' => $this->fish->id, 'storage_location_id' => $this->ice->id, 'adjusted_on' => today()->toDateString(), 'qty' => 2, 'unit_cost' => 90])->assertSessionHasNoErrors();

        $urls = ['dashboard', 'alerts', 'profile', 'settings', 'audit', 'rate.index', 'attendance', 'delivery.index', 'inventory.index',
            'inventory.movements', 'inventory.adjustments', 'inventory.temperatures', 'payment.index', 'report.index', 'platform.index', 'platform.create'];
        foreach (['fish', 'buyer-user', 'seller-user', 'supplier', 'user', 'branch', 'expense', 'role', 'vehicle', 'employee', 'storage', 'purchase', 'sale', 'selling', 'plan'] as $r) {
            array_push($urls, "$r.index", "$r.create");
        }
        foreach ($urls as $name) {
            $this->get(route('admin.'.$name))->assertOk();
        }
        foreach (['fish' => $this->fish->id, 'buyer-user' => $this->buyer->id, 'seller-user' => $this->agent->id, 'supplier' => $this->supplier->id,
            'user' => $this->owner->id, 'purchase' => $purchase->id, 'sale' => Sale::first()->id, 'selling' => Departureproduct::first()->id,
            'employee' => 1, 'vehicle' => 1, 'storage' => $this->ice->id, 'expense' => 1, 'branch' => 1, 'role' => 2] as $r => $id) {
            $this->get(route("admin.$r.edit", $id))->assertOk();
        }
        foreach ([route('admin.purchase.show', $purchase->id), route('admin.sale.show', 1), route('admin.selling.show', 1), route('admin.payment.show', 1),
            route('admin.payment.create', ['party_type' => 'seller', 'party_id' => $this->agent->id]), route('admin.platform.edit', 1),
            route('admin.party.statement', ['seller', $this->agent->id]), route('admin.party.statement', ['supplier', $this->supplier->id])] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (array_keys(\App\Http\Controllers\Admin\ReportController::REPORTS) as $report) {
            $this->get(route('admin.report.show', $report))->assertOk();
            $this->get(route('admin.report.show', [$report, 'export' => 'csv']))->assertOk()->streamedContent();
        }
    }
}

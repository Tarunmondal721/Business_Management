<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Departureproduct;
use App\Models\Fish;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockLot;
use App\Models\StorageLocation;
use App\Services\Accounts;
use App\Services\Alerts;
use App\Services\Reports;
use App\Support\Modules;

class DashboardController extends Controller
{
    public function index(Reports $reports, Accounts $accounts, Alerts $alerts)
    {
        $user = auth()->user();
        $data = ['alerts' => $alerts->all(), 'money' => null, 'stock' => null];

        if ($user->can('report.view')) {
            $from = now()->startOfMonth()->toDateString();
            $to = today()->toDateString();

            $trend = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = now()->startOfMonth()->subMonthsNoOverflow($i);
                $pl = $reports->profitAndLoss($month->toDateString(), $month->copy()->endOfMonth()->toDateString());
                $trend[] = ['label' => $month->format('M y'), 'revenue' => $pl['totalRevenue'], 'cost' => $pl['totalCost'], 'profit' => $pl['profit']];
            }
            $positive = fn (array $balances) => array_sum(array_filter($balances, fn ($v) => $v > 0));

            $data['money'] = [
                'month' => $reports->profitAndLoss($from, $to),
                'today' => Modules::enabled('sale')
                    ? (float) Sale::where('status', 'completed')->whereDate('doc_date', $to)->sum('total')
                    : $reports->profitAndLoss($to, $to)['revenue']['Sales'] ?? 0,
                'purchases' => (float) Purchase::where('status', 'completed')->whereDate('doc_date', '>=', $from)->sum('total'),
                'receivable' => $positive($accounts->balances('buyer')) + $positive($accounts->balances('seller')),
                'payable' => $positive($accounts->balances('supplier')),
                'trend' => $trend,
            ];
        }

        if ($user->can('inventory.view')) {
            $byFish = StockLot::where('qty_remaining', '>', 0)->whereIn('storage_location_id', StorageLocation::pluck('id'))
                ->groupBy('fish_id')->selectRaw('fish_id, sum(qty_remaining) as qty, sum(qty_remaining * unit_cost) as value')->get();
            $names = Fish::whereIn('id', $byFish->pluck('fish_id'))->pluck('name', 'id');
            $data['stock'] = [
                'qty' => (float) $byFish->sum('qty'),
                'value' => (float) $byFish->sum('value'),
                'top' => $byFish->sortByDesc('qty')->take(6)->map(fn ($r) => ['name' => $names[$r->fish_id] ?? '?', 'qty' => (float) $r->qty])->values(),
            ];
        }

        $data['pending'] = $user->can('selling.view')
            ? Departureproduct::with('seller')->whereIn('status', ['dispatched', 'arrived'])->orderBy('departure_date')->limit(6)->get() : null;
        $data['orders'] = $user->can('sale.view')
            ? Sale::with('party')->where('status', 'order')->orderBy('doc_date')->limit(6)->get() : null;
        $data['activity'] = $user->can('audit.view') ? AuditLog::with('user')->latest('id')->limit(8)->get() : null;

        return view('admin.dashboard.index', $data);
    }

    public function alerts(Alerts $alerts)
    {
        return view('admin.dashboard.alerts', ['alerts' => $alerts->all()]);
    }
}

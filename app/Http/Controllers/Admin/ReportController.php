<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BuyerUser;
use App\Models\Departureproduct;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SellerUser;
use App\Models\StockAdjustment;
use App\Models\StockLot;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Services\Accounts;
use App\Services\Reports;
use App\Support\Modules;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public const REPORTS = [
        'profit-loss' => ['Profit & Loss', 'fa-scale-balanced', 'Revenue, costs and net profit for a period.'],
        'sales' => ['Sales Register', 'fa-cash-register', 'Every completed direct sale.'],
        'purchases' => ['Purchase Register', 'fa-cart-arrow-down', 'Every received purchase.'],
        'consignments' => ['Consignment Profitability', 'fa-truck-fast', 'Weight shortage, deductions and margin per consignment.'],
        'outstanding' => ['Outstanding Balances', 'fa-hand-holding-dollar', 'Who owes you, and whom you owe.'],
        'stock' => ['Stock Valuation', 'fa-boxes-stacked', 'Stock on hand at cost.'],
        'wastage' => ['Wastage & Losses', 'fa-trash-can', 'Spoiled, damaged and rejected fish.'],
        'cash-book' => ['Cash Book', 'fa-book', 'All money in and out.'],
    ];

    /** The reports available to this company, named the way it knows them. */
    private static function reports(): array
    {
        $reports = self::REPORTS;
        if (! Modules::enabled('sale')) {
            unset($reports['sales']);
            $reports['consignments'] = ['Sales Profitability', 'fa-truck-fast', 'Weight shortage, deductions and margin per sale.'];
        }

        return $reports;
    }

    public function index()
    {
        return view('admin.report.index', ['reports' => self::reports()]);
    }

    public function show(Request $request, string $report, Reports $reports, Accounts $accounts)
    {
        abort_unless(isset(self::reports()[$report]), 404);
        $input = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
        $from = $input['from'] ?? now()->startOfMonth()->toDateString();
        $to = $input['to'] ?? today()->toDateString();
        $period = fn ($query, $column) => $query->whereDate($column, '>=', $from)->whereDate($column, '<=', $to);
        $n = fn ($v) => round((float) $v, 2);
        $dated = ! in_array($report, ['outstanding', 'stock']);

        [$head, $rows] = match ($report) {
            'profit-loss' => (function () use ($reports, $from, $to, $n) {
                $pl = $reports->profitAndLoss($from, $to);
                $rows = collect($pl['revenue'])->map(fn ($v, $k) => ['Revenue', $k, $n($v)])->values()
                    ->concat(collect($pl['costs'])->map(fn ($v, $k) => ['Cost', $k, $n($v)])->values())
                    ->push(['Total', 'Total revenue', $pl['totalRevenue']], ['Total', 'Total cost', $pl['totalCost']], ['Total', 'Net profit', $pl['profit']]);

                return [['Section', 'Head', 'Amount'], $rows];
            })(),
            'sales', 'purchases' => (function () use ($report, $period, $n) {
                $model = $report === 'sales' ? Sale::class : Purchase::class;
                $rows = $period($model::with('party', 'items')->where('status', 'completed'), 'doc_date')->orderBy('doc_date')->get()
                    ->map(fn ($d) => [$d->doc_date->format('d-m-Y'), $d->number, $d->party?->name, $n($d->items->sum('weight_kg')), $n($d->total), $n($d->paid_amount), $n($d->due)]);

                return [['Date', 'Number', $report === 'sales' ? 'Customer' : 'Supplier', 'Weight kg', 'Total', 'Paid', 'Due'], $rows];
            })(),
            'consignments' => [
                ['Date', 'Number', 'Agent', 'Status', 'Sent kg', 'Billed kg', 'Shortage kg', 'Gross', 'Commission + deductions', 'Booking cost', 'Fish cost', 'Margin'],
                $period(Departureproduct::with('seller', 'billItems'), 'departure_date')->orderBy('departure_date')->get()->map(function ($c) use ($n) {
                    $billed = $c->billItems->sum('bill_total_weight');
                    $settled = $c->status === 'settled';

                    return [$c->departure_date?->format('d-m-Y'), $c->number, $c->seller?->name, ucfirst($c->status), $n($c->total_weight), $n($billed),
                        $settled ? $n($c->total_weight - $billed) : 0, $n($c->gross_amount), $n($c->commission_amount + $c->other_deductions),
                        $n($c->total_booking_cost), $n($c->cost_amount), $settled ? $n($c->net_amount - $c->total_booking_cost - $c->cost_amount) : 0];
                }),
            ],
            'outstanding' => [
                ['Type', 'Name', 'Phone', 'Outstanding'],
                collect(['buyer' => [BuyerUser::class, 'Customer owes us'], 'seller' => [SellerUser::class, 'Agent owes us'], 'supplier' => [Supplier::class, 'We owe supplier']])
                    ->flatMap(function ($meta, $type) use ($accounts, $n) {
                        $balances = array_filter($accounts->balances($type), fn ($v) => abs($v) > 0.004);
                        arsort($balances);
                        $parties = $meta[0]::whereIn('id', array_keys($balances))->get()->keyBy('id');

                        return collect($balances)->map(fn ($v, $id) => [$meta[1], $parties[$id]->name, $parties[$id]->phone, $n($v)])->values();
                    }),
            ],
            'stock' => [
                ['Fish', 'Storage', 'Quantity kg', 'Value at cost'],
                StockLot::with('fish', 'location')->where('qty_remaining', '>', 0)->whereIn('storage_location_id', StorageLocation::pluck('id'))->get()
                    ->groupBy(fn ($l) => $l->fish_id.'-'.$l->storage_location_id)
                    ->map(fn ($g) => [$g->first()->fish->name, $g->first()->location->name, $n($g->sum('qty_remaining')), $n($g->sum(fn ($l) => $l->qty_remaining * $l->unit_cost))])
                    ->sortBy(0)->values(),
            ],
            'wastage' => [
                ['Date', 'Fish', 'Storage', 'Type', 'Quantity kg', 'Loss value', 'Reason'],
                $period(StockAdjustment::with('fish', 'location')->where('qty', '<', 0), 'adjusted_on')->orderBy('adjusted_on')->get()
                    ->map(fn ($a) => [$a->adjusted_on->format('d-m-Y'), $a->fish?->name, $a->location?->name, InventoryController::TYPES[$a->type], $n(-$a->qty), $n(-$a->value), $a->reason]),
            ],
            'cash-book' => [
                ['Date', 'Reference', 'Particulars', 'Method', 'Money in', 'Money out'],
                $reports->cashBook($from, $to)->map(fn ($r) => [now()->parse($r['date'])->format('d-m-Y'), $r['ref'], $r['particulars'], ucfirst($r['method']), $n($r['in']), $n($r['out'])]),
            ],
        };

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($head, $rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $head, escape: '');
                foreach ($rows as $row) {
                    // Stop spreadsheet programs treating user text as a formula.
                    fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row), escape: '');
                }
                fclose($out);
            }, "$report-$from-to-$to.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.report.show', ['report' => $report, 'meta' => self::reports()[$report], 'head' => $head, 'rows' => collect($rows), 'from' => $from, 'to' => $to, 'dated' => $dated]);
    }
}

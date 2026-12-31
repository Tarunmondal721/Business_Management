<?php

namespace App\Services;

use App\Models\CashEntry;
use App\Models\Departureproduct;
use App\Models\Payment;
use App\Models\Sale;
use App\Support\Modules;
use App\Models\StockAdjustment;

class Reports
{
    /** Accrual-basis profit and loss between two dates (inclusive). */
    public function profitAndLoss(string $from, string $to): array
    {
        $sales = Sale::where('status', 'completed')->whereDate('doc_date', '>=', $from)->whereDate('doc_date', '<=', $to);
        // A consignment earns revenue on the agent's billing date.
        $consignments = Departureproduct::where('status', 'settled')
            ->leftJoin('arrivalproducts as a', fn ($j) => $j->on('a.departure_id', '=', 'departureproducts.id')->whereNull('a.deleted_at'))
            ->whereRaw('date(coalesce(a.billing_date, departureproducts.departure_date)) between ? and ?', [$from, $to]);
        // Freight is paid on dispatch, whether or not the bill has arrived.
        $freight = Departureproduct::whereDate('departure_date', '>=', $from)->whereDate('departure_date', '<=', $to)->sum('total_booking_cost');
        $entries = CashEntry::whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)
            ->groupBy('type', 'category')->selectRaw('type, category, sum(amount) as total')->get();
        $wastage = -StockAdjustment::whereIn('type', ['wastage', 'damage', 'quality_reject', 'correction'])
            ->whereDate('adjusted_on', '>=', $from)->whereDate('adjusted_on', '<=', $to)->sum('value');

        $revenue = [
            'Direct sales' => (float) (clone $sales)->sum('total'),
            Modules::agentSaleName().(Modules::enabled('sale') ? ' sales' : 's') => (float) (clone $consignments)->sum('departureproducts.gross_amount'),
        ];
        foreach ($entries->where('type', 'income') as $row) {
            $revenue['Other income: '.$row->category] = (float) $row->total;
        }

        $costs = [
            'Cost of fish sold' => (float) (clone $sales)->sum('cost_amount') + (float) (clone $consignments)->sum('departureproducts.cost_amount'),
            'Agent commission' => (float) (clone $consignments)->sum('departureproducts.commission_amount'),
            'Agent deductions' => (float) (clone $consignments)->sum('departureproducts.other_deductions'),
            'Transport / booking' => (float) $freight,
            'Wastage & stock losses' => (float) $wastage,
        ];
        foreach ($entries->where('type', 'expense') as $row) {
            $costs[$row->category] = (float) $row->total;
        }

        if (! Modules::enabled('sale') && ! ($revenue['Direct sales'] ?? 0)) {
            unset($revenue['Direct sales']);
        }

        $totalRevenue = round(array_sum($revenue), 2);
        $totalCost = round(array_sum($costs), 2);

        return compact('revenue', 'costs', 'totalRevenue', 'totalCost') + ['profit' => round($totalRevenue - $totalCost, 2)];
    }

    /** Every movement of money, oldest first. */
    public function cashBook(string $from, string $to): \Illuminate\Support\Collection
    {
        $payments = Payment::whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)->get()->map(fn ($p) => [
            'date' => $p->paid_on->toDateString(), 'ref' => $p->number, 'particulars' => $p->party?->name ?? '-',
            'method' => $p->method, 'in' => $p->direction === 'in' ? (float) $p->amount : 0, 'out' => $p->direction === 'out' ? (float) $p->amount : 0,
        ]);
        $entries = CashEntry::whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->get()->map(fn ($e) => [
            'date' => $e->entry_date->toDateString(), 'ref' => ucfirst($e->type), 'particulars' => $e->category.($e->notes ? " - {$e->notes}" : ''),
            'method' => $e->method, 'in' => $e->type === 'income' ? (float) $e->amount : 0, 'out' => $e->type === 'expense' ? (float) $e->amount : 0,
        ]);
        // Freight booked on consignments is cash paid out on dispatch.
        $freight = Departureproduct::where('total_booking_cost', '>', 0)
            ->whereDate('departure_date', '>=', $from)->whereDate('departure_date', '<=', $to)->get()->map(fn ($c) => [
                'date' => $c->departure_date->toDateString(), 'ref' => $c->number, 'particulars' => Modules::agentSaleName().' booking',
                'method' => 'cash', 'in' => 0, 'out' => (float) $c->total_booking_cost,
            ]);

        return collect()->concat($payments)->concat($entries)->concat($freight)->sortBy('date')->values();
    }
}

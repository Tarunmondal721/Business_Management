<?php

namespace App\Services;

use App\Models\Departureproduct;
use App\Models\Fish;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockLot;
use App\Models\StorageLocation;
use App\Support\Modules;

/** Things that need attention right now, computed live so they can never go stale. */
class Alerts
{
    private ?array $cache = null;

    /** @return list<array{level:string, icon:string, text:string, url:string, permission:string}> */
    public function all(): array
    {
        return $this->cache ??= collect([
            ...$this->stock(), ...$this->storage(), ...$this->money(), ...$this->consignments(),
        ])->filter(fn ($a) => auth()->user()->can($a['permission']) && Modules::enabled(explode('.', $a['permission'])[0]))->values()->all();
    }

    private function alert(string $level, string $icon, string $text, string $url, string $permission): array
    {
        return compact('level', 'icon', 'text', 'url', 'permission');
    }

    private function stock(): array
    {
        $alerts = [];
        $low = Fish::active()->where('low_stock_kg', '>', 0)->withSum('lots as on_hand', 'qty_remaining')->get()
            ->filter(fn ($f) => (float) $f->on_hand < $f->low_stock_kg);
        foreach ($low as $fish) {
            $alerts[] = $this->alert('warning', 'fa-box-open', "Low stock: {$fish->name} (".number_format((float) $fish->on_hand, 1).' kg)', route('admin.inventory.index'), 'inventory.view');
        }

        $expiring = StockLot::where('qty_remaining', '>', 0)->whereNotNull('expires_on')
            ->whereDate('expires_on', '<=', now()->addDay())->with('fish')->get();
        foreach ($expiring as $lot) {
            $word = $lot->expires_on->lt(today()) ? 'expired' : 'expiring';
            $alerts[] = $this->alert('danger', 'fa-clock', "{$lot->fish->name}: ".number_format($lot->qty_remaining, 1)." kg $word ({$lot->expires_on->format('d M')})", route('admin.inventory.index'), 'inventory.view');
        }

        return $alerts;
    }

    private function storage(): array
    {
        return StorageLocation::active()->with('latestTemperature')->get()
            ->filter(function ($s) {
                $t = $s->latestTemperature?->temperature;

                return $t !== null && (($s->max_temp !== null && $t > $s->max_temp) || ($s->min_temp !== null && $t < $s->min_temp));
            })
            ->map(fn ($s) => $this->alert('danger', 'fa-temperature-high', "{$s->name} temperature out of range: {$s->latestTemperature->temperature}°C", route('admin.inventory.temperatures'), 'inventory.view'))
            ->values()->all();
    }

    private function money(): array
    {
        $alerts = [];
        foreach ([[Sale::class, 'sale', 'customer payment(s) overdue', 'admin.sale.index'], [Purchase::class, 'purchase', 'supplier payment(s) overdue', 'admin.purchase.index']] as [$class, $module, $text, $route]) {
            $row = $class::where('status', 'completed')->whereColumn('paid_amount', '<', 'total')->whereDate('due_date', '<', today())
                ->selectRaw('count(*) as n, sum(total - paid_amount) as due')->first();
            if ($row->n) {
                $alerts[] = $this->alert('danger', 'fa-indian-rupee-sign', "{$row->n} $text: ".money($row->due), route($route, ['payment' => 'overdue']), "$module.view");
            }
        }

        return $alerts;
    }

    private function consignments(): array
    {
        $days = (int) (auth()->user()->company?->setting('settlement_alert_days', 7) ?? 7);
        $pending = Departureproduct::whereIn('status', ['dispatched', 'arrived'])->whereDate('departure_date', '<=', now()->subDays($days))->count();

        return $pending ? [$this->alert('warning', 'fa-truck', "$pending ".strtolower(\App\Support\Modules::agentSaleName())."(s) awaiting the agent's bill for over $days days", route('admin.selling.index', ['status' => 'pending']), 'selling.view')] : [];
    }
}

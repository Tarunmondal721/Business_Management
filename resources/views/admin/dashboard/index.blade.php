@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="page-head"><div><h1>Welcome, {{ auth()->user()->name }}</h1><p>Here is how the business is doing.</p></div>
    <div class="d-flex gap-2 flex-wrap">
        @if (\App\Support\Modules::enabled('selling'))@can('selling.create')<a class="btn btn-primary" href="{{ route('admin.selling.create') }}"><i class="fa-solid fa-truck-fast me-1"></i>New {{ strtolower(\App\Support\Modules::agentSaleName()) }}</a>@endcan @endif
        @if (\App\Support\Modules::enabled('purchase'))@can('purchase.create')<a class="btn btn-outline-primary" href="{{ route('admin.purchase.create') }}">New purchase</a>@endcan @endif
        @if (\App\Support\Modules::enabled('sale'))@can('sale.create')<a class="btn btn-outline-primary" href="{{ route('admin.sale.create') }}">New sale</a>@endcan @endif
    </div>
</div>
@if ($money)
    <div class="row g-3 mb-3">
        @foreach ([
            ['Revenue this month', money($money['month']['totalRevenue']), 'fa-arrow-trend-up'],
            ['Net profit this month', money($money['month']['profit']), 'fa-sack-dollar'],
            ['Receivable', money($money['receivable']), 'fa-hand-holding-dollar'],
            ['Payable to suppliers', money($money['payable']), 'fa-file-invoice'],
            ["Today's sales", money($money['today']), 'fa-cash-register'],
            ['Purchases this month', money($money['purchases']), 'fa-cart-arrow-down'],
        ] as [$label, $value, $icon])
            <div class="col-sm-6 col-xl-4"><div class="card stat"><span class="ico"><i class="fa-solid {{ $icon }}"></i></span><span><small>{{ $label }}</small><strong>{{ $value }}</strong></span></div></div>
        @endforeach
    </div>
@endif
<div class="row g-3">
    @if ($money)
        <div class="col-xl-8"><div class="card h-100"><div class="card-header">Last 6 months</div><div class="card-body"><div style="height:280px"><canvas id="trend" aria-label="Revenue, cost and profit by month" role="img"></canvas></div></div></div></div>
    @endif
    <div class="col-xl-4"><div class="card h-100"><div class="card-header">Needs attention <a class="small" href="{{ route('admin.alerts') }}">View all</a></div>
        <div class="list-group list-group-flush">
            @forelse (array_slice($alerts, 0, 6) as $a)
                <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center" href="{{ $a['url'] }}"><i class="fa-solid {{ $a['icon'] }} text-{{ $a['level'] }}"></i><span>{{ $a['text'] }}</span></a>
            @empty
                <div class="empty"><i class="fa-regular fa-circle-check fa-2x d-block mb-2 text-success"></i>All clear.</div>
            @endforelse
        </div>
    </div></div>
    @if ($pending !== null && \App\Support\Modules::enabled('selling'))
        <div class="col-xl-6"><div class="card h-100"><div class="card-header">{{ \Illuminate\Support\Str::plural(\App\Support\Modules::agentSaleName()) }} awaiting bill</div><div class="table-responsive"><table class="table">
            <tbody>@forelse ($pending as $c)<tr><td><a href="{{ route('admin.selling.show', $c->id) }}">{{ $c->number }}</a></td><td>{{ $c->seller?->name }}</td><td>{{ $c->departure_date?->format('d M') }}</td><td class="num">{{ kg($c->total_weight) }}</td><td>@include('partials.status', ['status' => $c->status])</td></tr>@empty<tr><td class="empty">Nothing pending.</td></tr>@endforelse</tbody>
        </table></div></div></div>
    @endif
    @if ($stock && \App\Support\Modules::enabled('inventory'))
        <div class="col-xl-6"><div class="card h-100"><div class="card-header">Stock: {{ kg($stock['qty']) }} <span class="small text-secondary">{{ money($stock['value']) }} at cost</span></div><div class="table-responsive"><table class="table">
            <tbody>@forelse ($stock['top'] as $row)<tr><td>{{ $row['name'] }}</td><td class="num">{{ kg($row['qty']) }}</td></tr>@empty<tr><td class="empty">No stock recorded.</td></tr>@endforelse</tbody>
        </table></div></div></div>
    @endif
    @if ($orders !== null && $orders->isNotEmpty() && \App\Support\Modules::enabled('sale'))
        <div class="col-xl-6"><div class="card h-100"><div class="card-header">Open sales orders</div><div class="table-responsive"><table class="table">
            <tbody>@foreach ($orders as $o)<tr><td><a href="{{ route('admin.sale.show', $o->id) }}">{{ $o->number }}</a></td><td>{{ $o->party?->name }}</td><td>{{ $o->doc_date->format('d M') }}</td><td class="num">{{ money($o->total) }}</td></tr>@endforeach</tbody>
        </table></div></div></div>
    @endif
    @if ($activity !== null)
        <div class="col-xl-6"><div class="card h-100"><div class="card-header">Recent activity <a class="small" href="{{ route('admin.audit') }}">Audit log</a></div><div class="table-responsive"><table class="table">
            <tbody>@forelse ($activity as $log)<tr><td>{{ $log->user?->name ?? 'System' }}</td><td>{{ $log->event }} {{ \Illuminate\Support\Str::headline($log->auditable_type === 'Departureproduct' ? \App\Support\Modules::agentSaleName() : $log->auditable_type) }} #{{ $log->auditable_id }}</td><td class="text-secondary num">{{ $log->created_at->diffForHumans() }}</td></tr>@empty<tr><td class="empty">No activity yet.</td></tr>@endforelse</tbody>
        </table></div></div></div>
    @endif
</div>
@endsection
@if ($money)
    @push('scripts')
    <script src="{{ asset('assets/js/Chart.min.js') }}"></script>
    <script>
        const trend = @json($money['trend']);
        new Chart(document.getElementById('trend'), {
            data: {
                labels: trend.map((m) => m.label),
                datasets: [
                    { type: 'bar', label: 'Revenue', data: trend.map((m) => m.revenue), backgroundColor: '#0e7490', borderRadius: 4 },
                    { type: 'bar', label: 'Cost', data: trend.map((m) => m.cost), backgroundColor: '#cbd5e1', borderRadius: 4 },
                    { type: 'line', label: 'Profit', data: trend.map((m) => m.profit), borderColor: '#16a34a', backgroundColor: '#16a34a', tension: 0.3 },
                ],
            },
            options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
        });
    </script>
    @endpush
@endif

@extends('layouts.admin')
@section('title', 'Stock on Hand')
@section('content')
<div class="page-head"><div><h1>Stock on Hand</h1><p>{{ kg($lots->sum('qty_remaining')) }} · valued at {{ money($lots->sum(fn ($l) => $l->qty_remaining * $l->unit_cost)) }}</p></div>
    <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="{{ route('admin.inventory.movements') }}">Movement history</a><a class="btn btn-primary" href="{{ route('admin.inventory.adjustments') }}">Adjust stock</a></div>
</div>
<div class="row g-3 mb-1">
    @foreach ($locations as $location)
        @php $held = $lots->where('storage_location_id', $location->id)->sum('qty_remaining'); $pct = $location->capacity_kg > 0 ? min(100, round($held / $location->capacity_kg * 100)) : null; @endphp
        <div class="col-md-4 col-xl-3"><div class="card"><div class="card-body">
            <div class="fw-semibold">{{ $location->name }}</div><div class="h5 mb-1">{{ kg($held) }}</div>
            @if ($pct !== null)<div class="progress" style="height:6px" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar {{ $pct > 90 ? 'bg-danger' : '' }}" style="width:{{ $pct }}%"></div></div><div class="small text-secondary">{{ $pct }}% of {{ kg($location->capacity_kg) }}</div>@endif
        </div></div></div>
    @endforeach
</div>
<div class="card"><div class="card-header">Lots (oldest first — sell these first)</div><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Fish</th><th>Storage</th><th>Received</th><th>Best before</th><th class="num">Quantity</th><th class="num">Cost / kg</th><th class="num">Value</th></tr></thead>
    <tbody>
    @forelse ($lots as $lot)
        <tr><td>{{ $lot->fish?->name }}</td><td>{{ $lot->location?->name }}</td><td>{{ $lot->received_on->format('d M Y') }} <span class="text-secondary small">({{ (int) $lot->received_on->diffInDays(today()) }} d)</span></td>
            <td>@if ($lot->expires_on)<span class="badge-soft {{ $lot->expires_on->lt(today()) ? 'bad' : ($lot->expires_on->lte(today()->addDay()) ? 'warn' : '') }}">{{ $lot->expires_on->format('d M Y') }}</span>@else — @endif</td>
            <td class="num">{{ kg($lot->qty_remaining) }}</td><td class="num">{{ money($lot->unit_cost) }}</td><td class="num">{{ money($lot->qty_remaining * $lot->unit_cost) }}</td></tr>
    @empty
        <tr><td colspan="7" class="empty">No stock. Record a purchase (with a storage location) or add opening stock.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection

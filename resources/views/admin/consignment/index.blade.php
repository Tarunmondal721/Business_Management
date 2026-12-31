@extends('layouts.admin')
@section('title', \Illuminate\Support\Str::plural(\App\Support\Modules::agentSaleName()))
@section('content')
<div class="page-head">
    <div><h1>{{ \Illuminate\Support\Str::plural(\App\Support\Modules::agentSaleName()) }}</h1><p>{{ (int) $totals->bags }} bags · {{ kg($totals->weight) }} · Net billed {{ money($totals->net) }} · Due {{ money($totals->due) }}</p></div>
    @can('selling.create')<a class="btn btn-primary" href="{{ route('admin.selling.create') }}"><i class="fa-solid fa-plus me-1"></i>New {{ strtolower(\App\Support\Modules::agentSaleName()) }}</a>@endcan
</div>
<div class="card">
    <div class="card-header"><form class="filters" method="GET">
        <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Number or bag name" aria-label="Search">
        <select class="form-select" name="party" aria-label="Agent"><option value="">All agents</option>@foreach ($parties as $id => $name)<option value="{{ $id }}" @selected(request('party') == $id)>{{ $name }}</option>@endforeach</select>
        <select class="form-select" name="status" aria-label="Status"><option value="">Any status</option><option value="pending" @selected(request('status') === 'pending')>Awaiting bill</option>@foreach (['dispatched', 'arrived', 'settled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
        <input class="form-control" type="date" name="from" value="{{ request('from') }}" aria-label="From">
        <input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To">
        <button class="btn btn-outline-primary">Filter</button>
    </form></div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Number</th><th>Departed</th><th>Agent</th><th>Bags</th><th class="num">Weight</th><th>Status</th><th class="num">Booking cost</th><th class="num">Net bill</th><th class="num">Due</th></tr></thead>
        <tbody>
        @forelse ($consignments as $c)
            <tr>
                <td><a class="fw-semibold" href="{{ route('admin.selling.show', $c->id) }}">{{ $c->number }}</a><div class="small text-secondary">{{ $c->bag_name }}</div></td>
                <td>{{ $c->departure_date?->format('d M Y') }}</td>
                <td>{{ $c->seller?->name ?? '—' }}</td>
                <td>{{ (int) $c->total_quantity }}</td>
                <td class="num">{{ kg($c->total_weight) }}</td>
                <td>@include('partials.status', ['status' => $c->status])</td>
                <td class="num">{{ money($c->total_booking_cost) }}</td>
                <td class="num">{{ $c->status === 'settled' ? money($c->net_amount) : '—' }}</td>
                <td class="num">{{ $c->status === 'settled' ? money($c->due) : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="empty">No {{ strtolower(\App\Support\Modules::agentSaleName()) }}s found.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
{{ $consignments->links() }}
@endsection

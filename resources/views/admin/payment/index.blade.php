@extends('layouts.admin')
@section('title', 'Payments & Receipts')
@section('content')
<div class="page-head"><h1>Payments &amp; Receipts</h1>
    @can('payment.create')<div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-primary" href="{{ route('admin.payment.create', ['party_type' => 'seller']) }}">Receive from agent</a>
        @if (\App\Support\Modules::enabled('sale'))<a class="btn btn-outline-primary" href="{{ route('admin.payment.create', ['party_type' => 'buyer']) }}">Receive from customer</a>@endif
        <a class="btn btn-outline-primary" href="{{ route('admin.payment.create', ['party_type' => 'supplier']) }}">Pay supplier</a>
    </div>@endcan
</div>
<div class="card">
    <div class="card-header"><form class="filters" method="GET">
        <select class="form-select" name="party_type" aria-label="Party type"><option value="">All parties</option>@foreach (\App\Support\PartyType::ALL as $k => $t)<option value="{{ $k }}" @selected(request('party_type') === $k)>{{ $t['label'] }}</option>@endforeach</select>
        <select class="form-select" name="direction" aria-label="Direction"><option value="">In &amp; out</option><option value="in" @selected(request('direction') === 'in')>Received</option><option value="out" @selected(request('direction') === 'out')>Paid</option></select>
        <input class="form-control" type="date" name="from" value="{{ request('from') }}" aria-label="From">
        <input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To">
        <button class="btn btn-outline-primary">Filter</button>
    </form></div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Number</th><th>Date</th><th>Party</th><th>Method</th><th>Reference</th><th class="num">Received</th><th class="num">Paid</th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr><td><a class="fw-semibold" href="{{ route('admin.payment.show', $p->id) }}">{{ $p->number }}</a></td><td>{{ $p->paid_on->format('d M Y') }}</td>
                <td>{{ $p->party?->name }}<div class="small text-secondary">{{ \App\Support\PartyType::ALL[$p->party_type]['label'] }}</div></td>
                <td>{{ \App\Support\Options::METHODS[$p->method] ?? $p->method }}</td><td>{{ $p->reference }}</td>
                <td class="num">{{ $p->direction === 'in' ? money($p->amount) : '' }}</td><td class="num">{{ $p->direction === 'out' ? money($p->amount) : '' }}</td></tr>
        @empty
            <tr><td colspan="7" class="empty">No payments recorded.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
{{ $payments->links() }}
@endsection

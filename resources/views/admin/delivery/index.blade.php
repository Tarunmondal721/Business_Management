@extends('layouts.admin')
@section('title', 'Deliveries')
@section('content')
<div class="page-head"><h1>Sales deliveries</h1><form class="filters" method="GET"><select class="form-select" name="status" aria-label="Status" onchange="this.form.submit()"><option value="">All</option>@foreach (['pending', 'dispatched', 'delivered'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></form></div>
<div class="card"><div class="table-responsive"><table class="table">
    <thead><tr><th>Sale</th><th>Date</th><th>Customer</th><th>Address</th><th>Vehicle</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($sales as $s)
        <tr><td><a href="{{ route('admin.sale.show', $s->id) }}">{{ $s->number }}</a></td><td>{{ $s->doc_date->format('d M Y') }}</td><td>{{ $s->party?->name }}</td><td>{{ $s->delivery_address }}</td><td>{{ $s->vehicle?->number ?? '—' }}</td>
            <td>@can('vehicle.edit')<form method="POST" action="{{ route('admin.delivery.update', $s->id) }}">@csrf @method('PUT')<select class="form-select form-select-sm" name="delivery_status" aria-label="Delivery status" onchange="this.form.submit()">@foreach (['pending', 'dispatched', 'delivered'] as $st)<option value="{{ $st }}" @selected($s->delivery_status === $st)>{{ ucfirst($st) }}</option>@endforeach</select></form>@else @include('partials.status', ['status' => $s->delivery_status]) @endcan</td></tr>
    @empty
        <tr><td colspan="6" class="empty">No deliveries. Set a delivery status on a sale to see it here.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
{{ $sales->links() }}
@endsection

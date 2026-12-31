@extends('layouts.admin')
@section('title', $consignment->number)
@section('content')
@php $c = $consignment; $billed = $c->billItems->sum('bill_total_weight'); $d = fn ($v) => $v?->format('d M Y') ?? '—'; @endphp
<div class="page-head no-print">
    <h1>{{ $c->number }} @include('partials.status', ['status' => $c->status])</h1>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-light" href="{{ route('admin.selling.index') }}">Back</a>
        <button class="btn btn-outline-primary" type="button" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
        @if ($c->status === 'settled' && $c->due > 0)@can('payment.create')<a class="btn btn-outline-primary" href="{{ route('admin.payment.create', ['party_type' => 'seller', 'party_id' => $c->seller_id, 'target_id' => $c->id]) }}">Receive payment</a>@endcan @endif
        @can('selling.edit')<a class="btn btn-primary" href="{{ route('admin.selling.edit', $c->id) }}">{{ $c->status === 'settled' ? 'Edit' : 'Update arrival / bill' }}</a>@endcan
        @can('selling.delete')<form method="POST" action="{{ route('admin.selling.destroy', $c->id) }}" data-confirm="Cancel {{ $c->number }}? Stock and balances will be reversed.">@csrf @method('DELETE')<button class="btn btn-outline-danger">Cancel</button></form>@endcan
    </div>
</div>
<div class="card"><div class="card-body">
    @include('partials.letterhead', ['heading' => \App\Support\Modules::agentSaleName(), 'number' => $c->number, 'date' => $d($c->departure_date)])
    <div class="row g-3">
        @foreach ([
            'Market agent' => $c->seller?->name ?? '—', 'Bag name' => $c->bag_name, 'Bags' => (int) $c->total_quantity, 'Total weight' => kg($c->total_weight),
            'Booking cost' => money($c->total_booking_cost), 'Vehicle' => $c->vehicle?->number ?? '—', 'Expected arrival' => $d($c->expected_arrival_date),
            'Arrived' => $d($c->arrival?->arrival_date), 'Billed on' => $d($c->arrival?->billing_date),
        ] as $label => $value)
            <div class="col-6 col-md-3"><div class="text-secondary small">{{ $label }}</div><div class="fw-semibold">{{ $value }}</div></div>
        @endforeach
    </div>
    <h2 class="h6 mt-4">Dispatched</h2>
    <div class="table-responsive"><table class="table"><thead><tr><th>Fish</th><th class="num">Bags</th><th class="num">Weight / bag</th><th class="num">Total</th></tr></thead>
        <tbody>@foreach ($c->dispatchItems as $r)<tr><td>{{ $r->departureFish?->name }}</td><td class="num">{{ $r->departure_quantity }}</td><td class="num">{{ kg($r->departure_weight) }}</td><td class="num">{{ kg($r->departure_total_weight) }}</td></tr>@endforeach</tbody></table></div>
    @if ($c->billItems->isNotEmpty())
        <h2 class="h6 mt-4">Agent's bill</h2>
        <div class="table-responsive"><table class="table"><thead><tr><th>Fish</th><th class="num">Bags</th><th class="num">Total weight</th><th class="num">Price / kg</th><th class="num">Amount</th></tr></thead>
            <tbody>@foreach ($c->billItems as $r)<tr><td>{{ $r->arrivalFish?->name }}</td><td class="num">{{ $r->bill_quantity }}</td><td class="num">{{ kg($r->bill_total_weight) }}</td><td class="num">{{ money($r->bill_price) }}</td><td class="num">{{ money($r->bill_total_price) }}</td></tr>@endforeach</tbody></table></div>
        <div class="row justify-content-end mt-3"><div class="col-md-5"><table class="table table-sm">
            <tr><td>Weight shortage</td><td class="num">{{ kg($c->total_weight - $billed) }}</td></tr>
            <tr><td>Gross sale</td><td class="num">{{ money($c->gross_amount) }}</td></tr>
            <tr><td>Commission ({{ (float) $c->commission_percent }}%)</td><td class="num">-{{ money($c->commission_amount) }}</td></tr>
            <tr><td>Other deductions</td><td class="num">-{{ money($c->other_deductions) }}</td></tr>
            <tr class="fw-bold"><td>Net receivable</td><td class="num">{{ money($c->net_amount) }}</td></tr>
            <tr><td>Received</td><td class="num">{{ money($c->paid_amount) }}</td></tr>
            <tr class="fw-bold"><td>Balance due</td><td class="num">{{ money($c->due) }}</td></tr>
            <tr class="no-print"><td>Margin (net − booking cost − fish cost)</td><td class="num">{{ money($c->net_amount - $c->total_booking_cost - $c->cost_amount) }}</td></tr>
        </table></div></div>
    @endif
    @if ($c->notes)<p class="mb-0"><span class="text-secondary">Notes:</span> {{ $c->notes }}</p>@endif
    @if ($c->arrival?->files())
        <div class="mt-3 no-print"><div class="text-secondary small mb-1">Attached bills</div>
            @foreach ($c->arrival->files() as $i => $file)<a class="btn btn-sm btn-outline-primary me-1" target="_blank" rel="noopener" href="{{ route('admin.selling.attachment', [$c->id, $i]) }}"><i class="fa-solid fa-paperclip me-1"></i>Bill {{ $i + 1 }}</a>@endforeach
        </div>
    @endif
</div></div>
@endsection

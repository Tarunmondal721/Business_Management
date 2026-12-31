@extends('layouts.admin')
@section('title', $consignment ? 'Edit '.$consignment->number : 'New '.strtolower(\App\Support\Modules::agentSaleName()))
@section('content')
@php
    $c = $consignment;
    $dispatch = array_values(old('dispatch', $c?->dispatchItems->map(fn ($r) => ['fish_id' => $r->departure_fish_id, 'quantity' => $r->departure_quantity, 'weight' => $r->departure_weight])->all() ?? [[]]));
    $bill = array_values(old('bill', $c?->billItems->map(fn ($r) => ['fish_id' => $r->arrival_fish_id, 'quantity' => $r->bill_quantity, 'weight' => $r->bill_weight, 'price' => $r->bill_price])->all() ?? []));
    $date = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d') : null;
    $currency = auth()->user()->company->currency_symbol;
@endphp
<div class="page-head"><h1>{{ $c ? 'Edit '.$c->number : 'New '.strtolower(\App\Support\Modules::agentSaleName()) }}</h1><a class="btn btn-light" href="{{ route('admin.selling.index') }}">Back</a></div>
<form method="POST" enctype="multipart/form-data" action="{{ $c ? route('admin.selling.update', $c->id) : route('admin.selling.store') }}" data-calculate>
    @csrf @if ($c) @method('PUT') @endif
    <div class="card"><div class="card-header">1. Dispatch</div><div class="card-body"><div class="row g-3">
        <div class="col-md-4"><label class="form-label req" for="seller_id">Market agent</label><select class="form-select" id="seller_id" name="seller_id" required><option value="">Select</option>@foreach ($sellers as $s)<option value="{{ $s->id }}" data-commission="{{ $s->commission_percent }}" @selected(old('seller_id', $c?->seller_id) == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label req" for="departure_date">Departure date</label><input class="form-control" type="date" id="departure_date" name="departure_date" value="{{ old('departure_date', $date($c?->departure_date) ?? today()->toDateString()) }}" required></div>
        <div class="col-md-4"><label class="form-label" for="expected_arrival_date">Expected arrival</label><input class="form-control" type="date" id="expected_arrival_date" name="expected_arrival_date" value="{{ old('expected_arrival_date', $date($c?->expected_arrival_date)) }}"></div>
        <div class="col-md-3"><label class="form-label req" for="bag_name">Bag name / mark</label><input class="form-control" id="bag_name" name="bag_name" value="{{ old('bag_name', $c?->bag_name) }}" required></div>
        <div class="col-md-3"><label class="form-label req" for="total_quantity">Total bags</label><input class="form-control" type="number" min="1" step="1" id="total_quantity" name="total_quantity" value="{{ old('total_quantity', $c ? (int) $c->total_quantity : '') }}" required></div>
        <div class="col-md-3"><label class="form-label req" for="weight_per_bag">Weight per bag (kg)</label><input class="form-control" type="number" min="0.01" step="0.01" id="weight_per_bag" name="weight_per_bag" value="{{ old('weight_per_bag', $c?->weight_per_bag) }}" required><div class="form-text">Total: <span data-calc="bag_weight">0.00</span> kg</div></div>
        <div class="col-md-3"><label class="form-label req" for="booking_cost_per_bag">Booking cost per bag</label><input class="form-control" type="number" min="0" step="0.01" id="booking_cost_per_bag" name="booking_cost_per_bag" value="{{ old('booking_cost_per_bag', $c?->booking_cost_per_bag ?? 0) }}" required></div>
        @if (\App\Support\Modules::enabled('vehicle'))<div class="col-md-4"><label class="form-label" for="vehicle_id">Vehicle</label><select class="form-select" id="vehicle_id" name="vehicle_id"><option value="">-</option>@foreach ($vehicles as $id => $n)<option value="{{ $id }}" @selected(old('vehicle_id', $c?->vehicle_id) == $id)>{{ $n }}</option>@endforeach</select></div>@endif
        @if (\App\Support\Modules::enabled('inventory'))<div class="col-md-4"><label class="form-label" for="storage_location_id">Take fish from stock</label><select class="form-select" id="storage_location_id" name="storage_location_id"><option value="">Don't deduct from stock</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('storage_location_id', $c?->storage_location_id) == $l->id)>{{ $l->name }}</option>@endforeach</select></div>@endif
        <div class="col-12"><div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mb-0" aria-live="polite">
            <span><strong>Total booking cost</strong> <span class="small">= <span data-calc-count="bags">0</span> bags × {{ $currency }} <span data-calc="booking_rate">0.00</span> per bag</span></span>
            <span class="h4 fw-bold mb-0">{{ $currency }} <span data-calc="booking">0.00</span></span>
        </div></div>
    </div></div></div>

    <div class="card">
        <div class="card-header">Fish dispatched <button class="btn btn-sm btn-outline-primary" type="button" data-add="dispatch"><i class="fa-solid fa-plus me-1"></i>Add fish</button></div>
        <div class="table-responsive"><table class="table lines">
            <thead><tr><th>Fish</th><th>Bags</th><th>Weight / bag (kg)</th><th class="num">Total kg</th><th></th></tr></thead>
            <tbody data-lines="dispatch" data-next="{{ count($dispatch) }}" data-min="1">@foreach ($dispatch as $i => $line) @include('admin.consignment.line', ['group' => 'dispatch']) @endforeach</tbody>
            <tfoot><tr><td>Total</td><td data-total="qty">0</td><td></td><td class="num" data-total="weight">0.00</td><td></td></tr></tfoot>
        </table></div>
        <template data-template="dispatch">@include('admin.consignment.line', ['group' => 'dispatch', 'i' => '__i__', 'line' => []])</template>
    </div>

    <div class="card">
        <div class="card-header">2. Arrival &amp; agent's bill <span class="small text-secondary fw-normal">Fill in when the fish arrives and when the bill comes back.</span></div>
        <div class="card-body"><div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="arrival_date">Arrival date</label><input class="form-control" type="date" id="arrival_date" name="arrival_date" value="{{ old('arrival_date', $date($c?->arrival?->arrival_date)) }}"></div>
            <div class="col-md-4"><label class="form-label" for="billing_date">Billing date</label><input class="form-control" type="date" id="billing_date" name="billing_date" value="{{ old('billing_date', $date($c?->arrival?->billing_date)) }}"></div>
            <div class="col-md-4"><label class="form-label" for="attachment">Bill photo / PDF</label><input class="form-control" type="file" id="attachment" name="attachment[]" accept=".jpg,.jpeg,.png,.pdf" multiple><div class="form-text">Up to 4 MB each. @if ($c?->arrival?->files()){{ count($c->arrival->files()) }} file(s) already attached.@endif</div></div>
        </div></div>
    </div>

    <div class="card">
        <div class="card-header">Billed fish <button class="btn btn-sm btn-outline-primary" type="button" data-add="bill"><i class="fa-solid fa-plus me-1"></i>Add bill line</button></div>
        <div class="table-responsive"><table class="table lines">
            <thead><tr><th>Fish</th><th>Bags</th><th>Weight / bag (kg)</th><th class="num">Total kg</th><th>Price / kg</th><th class="num">Amount</th><th></th></tr></thead>
            <tbody data-lines="bill" data-next="{{ count($bill) }}">@foreach ($bill as $i => $line) @include('admin.consignment.line', ['group' => 'bill']) @endforeach</tbody>
            <tfoot><tr><td>Total</td><td data-total="qty">0</td><td></td><td class="num" data-total="weight">0.00</td><td></td><td class="num" data-total="amount">0.00</td><td></td></tr></tfoot>
        </table></div>
        <template data-template="bill">@include('admin.consignment.line', ['group' => 'bill', 'i' => '__i__', 'line' => []])</template>
        <div class="card-body border-top"><div class="row g-3">
            <div class="col-md-3"><label class="form-label" for="commission_percent">Agent commission %</label><input class="form-control" type="number" min="0" max="100" step="0.01" id="commission_percent" name="commission_percent" value="{{ old('commission_percent', $c?->commission_percent) }}"><div class="form-text">{{ $currency }} <span data-calc="commission">0.00</span></div></div>
            <div class="col-md-3"><label class="form-label" for="other_deductions">Other deductions</label><input class="form-control" type="number" min="0" step="0.01" id="other_deductions" name="other_deductions" value="{{ old('other_deductions', $c?->other_deductions) }}"><div class="form-text">Labour, ice, market fee…</div></div>
            <div class="col-md-6 text-md-end"><div class="text-secondary">Net receivable from agent</div><div class="h4 fw-bold mb-0">{{ $currency }} <span data-calc="net">0.00</span></div></div>
            <div class="col-12"><label class="form-label" for="notes">Notes</label><textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes', $c?->notes) }}</textarea></div>
        </div></div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-3">
        <button class="btn btn-primary"><i class="fa-solid fa-check me-1"></i>Save {{ strtolower(\App\Support\Modules::agentSaleName()) }}</button>
        <span>Booking cost: <strong>{{ $currency }} <span data-calc="booking">0.00</span></strong></span>
    </div>
</form>
@endsection
@push('scripts')
<script>
    // Use the agent's usual commission when an agent is picked.
    document.getElementById('seller_id').addEventListener('change', (e) => {
        const field = document.getElementById('commission_percent');
        field.value = e.target.selectedOptions[0]?.dataset.commission || '';
        field.dispatchEvent(new Event('input', { bubbles: true }));
    });
</script>
@endpush

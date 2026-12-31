@extends('layouts.admin')
@section('title', ($document ? 'Edit ' : 'New ').strtolower($meta['singular']))
@section('content')
@php
    $lines = array_values(old('items', $document?->items->toArray() ?? [['storage_location_id' => $locations->first()?->id]]));
    $key = $meta['key'];
    $completed = $document?->status === 'completed';
    $v = fn ($name, $default = null) => old($name, $document?->{$name} instanceof \DateTimeInterface ? $document->{$name}->format('Y-m-d') : ($document?->{$name} ?? $default));
@endphp
<div class="page-head"><h1>{{ $document ? 'Edit '.$document->number : 'New '.strtolower($meta['singular']) }}</h1><a class="btn btn-light" href="{{ route($meta['route'].'.index') }}">Back</a></div>
<form method="POST" action="{{ $document ? route($meta['route'].'.update', $document->id) : route($meta['route'].'.store') }}" data-calculate data-rates='@json($rates)' data-rate-kind="{{ $meta['kind'] }}">
    @csrf @if ($document) @method('PUT') @endif
    <div class="card"><div class="card-body"><div class="row g-3">
        <div class="col-md-4"><label class="form-label req" for="party">{{ $meta['partyLabel'] }}</label><select class="form-select" id="party" name="{{ $key }}" required><option value="">Select</option>@foreach ($parties as $p)<option value="{{ $p->id }}" @selected($v($key, request('party')) == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label req" for="doc_date">Date</label><input class="form-control" type="date" id="doc_date" name="doc_date" value="{{ $v('doc_date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
        <div class="col-md-2"><label class="form-label" for="due_date">Payment due</label><input class="form-control" type="date" id="due_date" name="due_date" value="{{ $v('due_date') }}"></div>
        <div class="col-md-3"><label class="form-label req" for="status">Type</label>
            <select class="form-select" id="status" name="status">
                <option value="completed" @selected($v('status', 'completed') === 'completed')>{{ $meta['kind'] === 'purchase' ? 'Purchase (goods received)' : 'Sale (goods handed over)' }}</option>
                @unless ($completed)<option value="order" @selected($v('status') === 'order')>{{ $meta['singular'] }} order (book only)</option>@endunless
            </select>
        </div>
    </div></div></div>

    <div class="card">
        <div class="card-header">Fish <button class="btn btn-sm btn-outline-primary" type="button" data-add="items"><i class="fa-solid fa-plus me-1"></i>Add line</button></div>
        <div class="table-responsive"><table class="table lines">
            <thead><tr><th>Fish</th><th>{{ $meta['kind'] === 'purchase' ? 'Store into' : 'Take from' }}</th>@if ($meta['kind'] === 'purchase')<th>Grade</th>@endif<th>Weight (kg)</th><th>Rate / kg</th><th class="num">Amount</th><th></th></tr></thead>
            <tbody data-lines="items" data-next="{{ count($lines) }}" data-min="1">
                @foreach ($lines as $i => $line) @include('admin.trade.line') @endforeach
            </tbody>
            <tfoot><tr><td colspan="{{ $meta['kind'] === 'purchase' ? 3 : 2 }}">Subtotal</td><td><span data-total="weight">0.00</span> kg</td><td></td><td class="num" data-total="amount">0.00</td><td></td></tr></tfoot>
        </table></div>
        <template data-template="items">@include('admin.trade.line', ['i' => '__i__', 'line' => ['storage_location_id' => $locations->first()?->id]])</template>
    </div>

    <div class="card"><div class="card-body"><div class="row g-3">
        <div class="col-md-3"><label class="form-label" for="discount">Discount</label><input class="form-control" type="number" step="0.01" min="0" id="discount" name="discount" value="{{ $v('discount', 0) }}"></div>
        <div class="col-md-3"><label class="form-label" for="other_charges">{{ $meta['kind'] === 'purchase' ? 'Ice / freight / other charges' : 'Delivery / other charges' }}</label><input class="form-control" type="number" step="0.01" min="0" id="other_charges" name="other_charges" value="{{ $v('other_charges', 0) }}"></div>
        <div class="col-md-6 text-md-end align-self-end"><div class="text-secondary">Bill total</div><div class="h4 fw-bold mb-0">{{ $document?->company?->currency_symbol ?? auth()->user()->company->currency_symbol }} <span data-calc="total">0.00</span></div></div>
        @if ($meta['kind'] === 'sale' && \App\Support\Modules::enabled('vehicle'))
            <div class="col-md-3"><label class="form-label" for="delivery_status">Delivery</label><select class="form-select" id="delivery_status" name="delivery_status"><option value="">Customer collects</option>@foreach (['pending', 'dispatched', 'delivered'] as $s)<option value="{{ $s }}" @selected($v('delivery_status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label" for="vehicle_id">Vehicle</label><select class="form-select" id="vehicle_id" name="vehicle_id"><option value="">-</option>@foreach ($vehicles as $id => $n)<option value="{{ $id }}" @selected($v('vehicle_id') == $id)>{{ $n }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="delivery_address">Delivery address</label><input class="form-control" id="delivery_address" name="delivery_address" value="{{ $v('delivery_address') }}"></div>
        @endif
        <div class="col-12"><label class="form-label" for="notes">Notes</label><textarea class="form-control" id="notes" name="notes" rows="2">{{ $v('notes') }}</textarea></div>
    </div></div></div>
    <button class="btn btn-primary"><i class="fa-solid fa-check me-1"></i>Save</button>
</form>
@endsection

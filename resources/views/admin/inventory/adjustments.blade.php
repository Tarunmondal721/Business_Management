@extends('layouts.admin')
@section('title', 'Wastage & adjustments')
@section('content')
@php $types = \App\Http\Controllers\Admin\InventoryController::TYPES; @endphp
<div class="page-head"><h1>Wastage, quality &amp; stock adjustments</h1></div>
@can('inventory.create')
<form class="card" method="POST" action="{{ route('admin.inventory.adjustments.store') }}">
    @csrf
    <div class="card-header">New entry</div>
    <div class="card-body"><div class="row g-3">
        <div class="col-md-3"><label class="form-label req" for="type">Type</label><select class="form-select" id="type" name="type">@foreach ($types as $k => $v)<option value="{{ $k }}" @selected(old('type', 'wastage') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label req" for="fish_id">Fish</label><select class="form-select" id="fish_id" name="fish_id" required><option value="">Select</option>@foreach ($fish as $f)<option value="{{ $f->id }}" @selected(old('fish_id') == $f->id)>{{ $f->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label req" for="loc">Storage</label><select class="form-select" id="loc" name="storage_location_id" required>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('storage_location_id') == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label req" for="on">Date</label><input class="form-control" type="date" id="on" name="adjusted_on" value="{{ old('adjusted_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
        <div class="col-md-3"><label class="form-label req" for="qty">Quantity (kg)</label><input class="form-control" type="number" step="0.01" id="qty" name="qty" value="{{ old('qty') }}" required><div class="form-text">For a count correction, use a minus sign to remove.</div></div>
        <div class="col-md-3"><label class="form-label" for="unit_cost">Cost / kg (when adding)</label><input class="form-control" type="number" step="0.01" min="0" id="unit_cost" name="unit_cost" value="{{ old('unit_cost') }}"></div>
        <div class="col-md-6"><label class="form-label" for="reason">Reason</label><input class="form-control" id="reason" name="reason" value="{{ old('reason') }}"></div>
        <div class="col-12"><button class="btn btn-primary">Save entry</button></div>
    </div></div>
</form>
@endcan
<div class="card"><div class="table-responsive"><table class="table">
    <thead><tr><th>Date</th><th>Type</th><th>Fish</th><th>Storage</th><th class="num">Quantity</th><th class="num">Value</th><th>Reason</th><th></th></tr></thead>
    <tbody>
    @forelse ($adjustments as $a)
        <tr><td>{{ $a->adjusted_on->format('d M Y') }}</td><td>{{ $types[$a->type] }}</td><td>{{ $a->fish?->name }}</td><td>{{ $a->location?->name }}</td><td class="num">{{ kg($a->qty) }}</td><td class="num">{{ money($a->value) }}</td><td>{{ $a->reason }}</td>
            <td class="num">@can('inventory.delete')<form method="POST" action="{{ route('admin.inventory.adjustments.destroy', $a->id) }}" data-confirm="Reverse this entry?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" title="Reverse" aria-label="Reverse"><i class="fa-solid fa-rotate-left"></i></button></form>@endcan</td></tr>
    @empty
        <tr><td colspan="8" class="empty">No entries yet.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
{{ $adjustments->links() }}
@endsection

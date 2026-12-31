@extends('layouts.admin')
@section('title', 'Record payment')
@section('content')
<div class="page-head"><h1>{{ $config['natural'] === 'in' ? 'Receive from' : 'Pay' }} {{ strtolower($config['label']) }}</h1><a class="btn btn-light" href="{{ route('admin.payment.index') }}">Back</a></div>
<form method="POST" action="{{ route('admin.payment.store') }}">
    @csrf
    <input type="hidden" name="party_type" value="{{ $type }}">
    <div class="card"><div class="card-body"><div class="row g-3">
        <div class="col-md-6"><label class="form-label req" for="party_id">{{ $config['label'] }}</label><select class="form-select" id="party_id" name="party_id" required><option value="">Select</option>@foreach ($parties as $id => $name)<option value="{{ $id }}" @selected(old('party_id', $partyId) == $id)>{{ $name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="target_id">Against bill</label><select class="form-select" id="target_id" name="target_id"><option value="">Oldest dues first</option>@foreach ($bills as $b)<option value="{{ $b->id }}" data-due="{{ $b->{$config['amount']} - $b->paid_amount }}" @selected(old('target_id', $targetId) == $b->id)>{{ $b->number }} — due {{ money($b->{$config['amount']} - $b->paid_amount) }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label req" for="amount">Amount</label><input class="form-control" type="number" step="0.01" min="0.01" id="amount" name="amount" value="{{ old('amount', ($b = $bills->firstWhere('id', $targetId)) ? round($b->{$config['amount']} - $b->paid_amount, 2) : '') }}" required></div>
        <div class="col-md-3"><label class="form-label req" for="direction">Direction</label><select class="form-select" id="direction" name="direction">
            <option value="{{ $config['natural'] }}">{{ $config['natural'] === 'in' ? 'Money received' : 'Money paid' }}</option>
            <option value="{{ $config['natural'] === 'in' ? 'out' : 'in' }}" @selected(old('direction') && old('direction') !== $config['natural'])>{{ $config['natural'] === 'in' ? 'Refund to them' : 'Refund from them' }}</option>
        </select></div>
        <div class="col-md-3"><label class="form-label req" for="paid_on">Date</label><input class="form-control" type="date" id="paid_on" name="paid_on" value="{{ old('paid_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
        <div class="col-md-3"><label class="form-label req" for="method">Method</label><select class="form-select" id="method" name="method">@foreach (\App\Support\Options::METHODS as $k => $v)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="reference">Reference / cheque no.</label><input class="form-control" id="reference" name="reference" value="{{ old('reference') }}"></div>
        <div class="col-md-6"><label class="form-label" for="notes">Notes</label><input class="form-control" id="notes" name="notes" value="{{ old('notes') }}"></div>
    </div></div></div>
    <button class="btn btn-primary">Save payment</button>
</form>
@endsection
@push('scripts')
<script>
    // Choosing a party reloads the page with their open bills.
    document.getElementById('party_id').addEventListener('change', (e) => {
        location.search = new URLSearchParams({ party_type: @json($type), party_id: e.target.value });
    });
    document.getElementById('target_id').addEventListener('change', (e) => {
        const due = e.target.selectedOptions[0]?.dataset.due;
        if (due) document.getElementById('amount').value = Number(due).toFixed(2);
    });
</script>
@endpush

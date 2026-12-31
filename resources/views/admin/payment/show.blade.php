@extends('layouts.admin')
@section('title', $payment->number)
@section('content')
@php $label = \App\Support\PartyType::ALL[$payment->party_type]['label']; @endphp
<div class="page-head no-print"><h1>{{ $payment->number }}</h1>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-light" href="{{ route('admin.payment.index') }}">Back</a>
        <a class="btn btn-outline-primary" href="{{ route('admin.party.statement', [$payment->party_type, $payment->party_id]) }}">Statement</a>
        <button class="btn btn-primary" type="button" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
        @can('payment.delete')<form method="POST" action="{{ route('admin.payment.destroy', $payment->id) }}" data-confirm="Delete this payment? Balances will be recalculated.">@csrf @method('DELETE')<button class="btn btn-outline-danger">Delete</button></form>@endcan
    </div>
</div>
<div class="card"><div class="card-body">
    @include('partials.letterhead', ['heading' => $payment->direction === 'in' ? 'Receipt' : 'Payment Voucher', 'number' => $payment->number, 'date' => $payment->paid_on->format('d M Y')])
    <p class="fs-6">{{ $payment->direction === 'in' ? 'Received from' : 'Paid to' }} <strong>{{ $payment->party?->name }}</strong> ({{ strtolower($label) }}) the sum of <strong>{{ money($payment->amount) }}</strong> by {{ strtolower(\App\Support\Options::METHODS[$payment->method] ?? $payment->method) }}{{ $payment->reference ? ', reference '.$payment->reference : '' }}.</p>
    @if ($payment->notes)<p>{{ $payment->notes }}</p>@endif
    <p class="text-secondary">Outstanding after all payments to date: {{ money($balance) }}</p>
    <div class="d-flex justify-content-between mt-5 pt-4 small text-secondary"><span>Received by</span><span>Authorised signature</span></div>
</div></div>
@endsection

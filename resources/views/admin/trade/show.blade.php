@extends('layouts.admin')
@section('title', $document->number)
@section('content')
@php $heading = $document->status === 'order' ? $meta['singular'].' Order' : ($meta['kind'] === 'sale' ? 'Invoice' : 'Purchase Bill'); @endphp
<div class="page-head no-print">
    <div><h1>{{ $document->number }} @include('partials.status', ['status' => $document->status])</h1></div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-light" href="{{ route($meta['route'].'.index') }}">Back</a>
        <button class="btn btn-outline-primary" type="button" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
        @if ($document->status !== 'cancelled')
            @if ($document->status === 'completed' && $document->due > 0)
                @can('payment.create')<a class="btn btn-outline-primary" href="{{ route('admin.payment.create', ['party_type' => $meta['partyType'], 'party_id' => $document->{$meta['key']}, 'target_id' => $document->id]) }}">{{ $meta['kind'] === 'sale' ? 'Receive payment' : 'Pay supplier' }}</a>@endcan
            @endif
            @can($meta['permission'].'.edit')<a class="btn btn-primary" href="{{ route($meta['route'].'.edit', $document->id) }}">{{ $document->status === 'order' ? 'Edit / convert' : 'Edit' }}</a>@endcan
            @can($meta['permission'].'.delete')<form method="POST" action="{{ route($meta['route'].'.destroy', $document->id) }}" data-confirm="Cancel {{ $document->number }}? Stock and balances will be reversed.">@csrf @method('DELETE')<button class="btn btn-outline-danger">Cancel</button></form>@endcan
        @endif
    </div>
</div>
<div class="card"><div class="card-body">
    @include('partials.letterhead', ['number' => $document->number, 'date' => $document->doc_date->format('d M Y')])
    <div class="mb-3"><div class="text-secondary small">{{ $meta['partyLabel'] }}</div><div class="fw-semibold">{{ $document->party?->name }}</div><div class="small">{{ $document->party?->phone }} {{ $document->party?->address }}</div></div>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Fish</th><th class="no-print">Storage</th>@if ($meta['kind'] === 'purchase')<th>Grade</th>@endif<th class="num">Weight</th><th class="num">Rate</th><th class="num">Amount</th></tr></thead>
        <tbody>@foreach ($document->items as $item)<tr><td>{{ $item->fish?->name }}</td><td class="no-print">{{ $item->location?->name ?? '—' }}</td>@if ($meta['kind'] === 'purchase')<td>{{ $item->grade ?: '—' }}</td>@endif<td class="num">{{ kg($item->weight_kg) }}</td><td class="num">{{ money($item->rate) }}</td><td class="num">{{ money($item->amount) }}</td></tr>@endforeach</tbody>
    </table></div>
    <div class="row justify-content-end mt-3"><div class="col-md-4"><table class="table table-sm">
        <tr><td>Subtotal</td><td class="num">{{ money($document->subtotal) }}</td></tr>
        @if ($document->discount > 0)<tr><td>Discount</td><td class="num">-{{ money($document->discount) }}</td></tr>@endif
        @if ($document->other_charges > 0)<tr><td>Other charges</td><td class="num">{{ money($document->other_charges) }}</td></tr>@endif
        <tr class="fw-bold"><td>Total</td><td class="num">{{ money($document->total) }}</td></tr>
        @if ($document->status === 'completed')<tr><td>Paid</td><td class="num">{{ money($document->paid_amount) }}</td></tr><tr class="fw-bold"><td>Balance due</td><td class="num">{{ money($document->due) }}</td></tr>@endif
    </table></div></div>
    @if ($document->notes)<p class="mb-0"><span class="text-secondary">Notes:</span> {{ $document->notes }}</p>@endif
    @if ($meta['kind'] === 'sale')<p class="text-center text-secondary small mt-3 mb-0">{{ auth()->user()->company->setting('invoice_footer') }}</p>@endif
</div></div>
@endsection

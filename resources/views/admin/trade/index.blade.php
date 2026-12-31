@extends('layouts.admin')
@section('title', $meta['title'])
@section('content')
<div class="page-head">
    <div><h1>{{ $meta['title'] }} &amp; Orders</h1><p>Total {{ money($totals->total) }} · Unpaid {{ money($totals->due) }}</p></div>
    @can($meta['permission'].'.create')<a class="btn btn-primary" href="{{ route($meta['route'].'.create') }}"><i class="fa-solid fa-plus me-1"></i>New {{ strtolower($meta['singular']) }}</a>@endcan
</div>
<div class="card">
    <div class="card-header"><form class="filters" method="GET">
        <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Number" aria-label="Number">
        <select class="form-select" name="party" aria-label="{{ $meta['partyLabel'] }}"><option value="">All {{ strtolower($meta['partyLabel']) }}s</option>@foreach ($parties as $id => $name)<option value="{{ $id }}" @selected(request('party') == $id)>{{ $name }}</option>@endforeach</select>
        <select class="form-select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (['order', 'completed', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
        <select class="form-select" name="payment" aria-label="Payment"><option value="">Any payment</option><option value="due" @selected(request('payment') === 'due')>Unpaid</option><option value="overdue" @selected(request('payment') === 'overdue')>Overdue</option></select>
        <input class="form-control" type="date" name="from" value="{{ request('from') }}" aria-label="From">
        <input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To">
        <button class="btn btn-outline-primary">Filter</button>
    </form></div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Number</th><th>Date</th><th>{{ $meta['partyLabel'] }}</th><th>Status</th><th>Payment</th><th class="num">Total</th><th class="num">Due</th></tr></thead>
        <tbody>
        @forelse ($documents as $d)
            <tr>
                <td><a class="fw-semibold" href="{{ route($meta['route'].'.show', $d->id) }}">{{ $d->number }}</a></td>
                <td>{{ $d->doc_date->format('d M Y') }}</td>
                <td>{{ $d->party?->name }}</td>
                <td>@include('partials.status', ['status' => $d->status])</td>
                <td>@if ($d->status === 'completed') @include('partials.paid', ['paid' => $d->paid_amount, 'total' => $d->total]) @else — @endif</td>
                <td class="num">{{ money($d->total) }}</td>
                <td class="num">{{ $d->status === 'completed' ? money($d->due) : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">No {{ strtolower($meta['title']) }} found.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
{{ $documents->links() }}
@endsection

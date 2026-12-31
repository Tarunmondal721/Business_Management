@extends('layouts.admin')
@section('title', 'Daily rates')
@section('content')
<div class="page-head"><div><h1>Daily rate board</h1><p>Saved rates are filled in automatically on purchase and sale bills.</p></div>
    <form class="filters" method="GET"><input class="form-control" type="date" name="date" value="{{ $date }}" aria-label="Date" onchange="this.form.submit()"></form></div>
<form method="POST" action="{{ route('admin.rate.save') }}">
    @csrf <input type="hidden" name="date" value="{{ $date }}">
    <div class="card"><div class="table-responsive"><table class="table">
        <thead><tr><th>Fish</th><th>Purchase rate / kg</th><th>Sale rate / kg</th><th>Previous (buy / sell)</th></tr></thead>
        <tbody>
        @forelse ($fish as $f)
            <tr><td class="fw-semibold">{{ $f->name }}</td>
                <td><input class="form-control" type="number" step="0.01" min="0" name="rates[{{ $f->id }}][purchase]" value="{{ $current[$f->id]->purchase_rate ?? '' }}" aria-label="{{ $f->name }} purchase rate"></td>
                <td><input class="form-control" type="number" step="0.01" min="0" name="rates[{{ $f->id }}][sale]" value="{{ $current[$f->id]->sale_rate ?? '' }}" aria-label="{{ $f->name }} sale rate"></td>
                <td class="text-secondary">{{ isset($previous[$f->id]) ? money($previous[$f->id]->purchase_rate).' / '.money($previous[$f->id]->sale_rate) : '—' }}</td></tr>
        @empty
            <tr><td colspan="4" class="empty">Add fish varieties first.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
    @can('rate.edit')@if ($fish->isNotEmpty())<button class="btn btn-primary">Save rates</button>@endif @endcan
</form>
@endsection

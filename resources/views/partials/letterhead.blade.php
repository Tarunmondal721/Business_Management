@php $company = auth()->user()->company; @endphp
<div class="d-flex justify-content-between border-bottom pb-3 mb-3 flex-wrap gap-3">
    <div>
        <div class="h5 fw-bold mb-1">{{ $company->name }}</div>
        <div class="text-secondary small">{{ $company->address }}@if ($company->phone)<br>Phone: {{ $company->phone }}@endif @if ($company->email)<br>{{ $company->email }}@endif @if ($company->tax_number)<br>Tax no: {{ $company->tax_number }}@endif</div>
    </div>
    <div class="text-end"><div class="h5 text-uppercase mb-1">{{ $heading }}</div><div class="fw-semibold">{{ $number }}</div><div class="text-secondary small">{{ $date }}</div></div>
</div>

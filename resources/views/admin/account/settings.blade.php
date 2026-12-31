@extends('layouts.admin')
@section('title', 'Company settings')
@section('content')
<div class="page-head"><h1>Company settings</h1></div>
<form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')
    <div class="card"><div class="card-header">Business details (printed on invoices)</div><div class="card-body"><div class="row g-3">
        @foreach (['name' => 'Business name', 'phone' => 'Phone', 'email' => 'Email', 'address' => 'Address', 'tax_number' => 'Tax / GST number', 'currency_symbol' => 'Currency symbol'] as $key => $label)
            <div class="col-md-4"><label class="form-label" for="{{ $key }}">{{ $label }}</label><input class="form-control" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $company->{$key}) }}" @required(in_array($key, ['name', 'currency_symbol']))></div>
        @endforeach
        <div class="col-md-4"><label class="form-label" for="logo">Logo</label><input class="form-control" type="file" id="logo" name="logo" accept="image/png,image/jpeg"></div>
        <div class="col-md-8"><label class="form-label" for="footer">Invoice footer note</label><input class="form-control" id="footer" name="invoice_footer" value="{{ old('invoice_footer', $company->setting('invoice_footer')) }}"></div>
    </div></div></div>
    <div class="card"><div class="card-header">Workflow</div><div class="card-body"><div class="row g-3">
        <div class="col-md-4"><label class="form-label req" for="days">Remind about unbilled {{ strtolower(\App\Support\Modules::agentSaleName()) }}s after (days)</label><input class="form-control" type="number" min="1" max="90" id="days" name="settlement_alert_days" value="{{ old('settlement_alert_days', $company->setting('settlement_alert_days', 7)) }}" required></div>
        <div class="col-md-8"><label class="form-label" for="cats">Expense categories (comma separated)</label><input class="form-control" id="cats" name="expense_categories" value="{{ old('expense_categories', $company->setting('expense_categories', implode(', ', \App\Support\Options::EXPENSE_CATEGORIES))) }}"></div>
        <div class="col-12"><span class="form-label d-block">Modules in use</span>
            @foreach (\App\Support\Modules::TOGGLEABLE as $key => $label)
                <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="modules[]" value="{{ $key }}" @checked(in_array($key, old('modules', $company->modules ?? array_keys(\App\Support\Modules::TOGGLEABLE))))> {{ $label }}</label>
            @endforeach
        </div>
    </div></div></div>
    @can('setting.edit')<button class="btn btn-primary">Save settings</button>@endcan
</form>
@endsection

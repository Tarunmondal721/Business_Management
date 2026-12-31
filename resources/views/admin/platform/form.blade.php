@extends('layouts.admin')
@section('title', $company ? 'Edit company' : 'Add company')
@section('content')
<div class="page-head"><h1>{{ $company ? 'Edit company' : 'Add company' }}</h1><a class="btn btn-light" href="{{ route('admin.platform.index') }}">Back</a></div>
<form method="POST" action="{{ $company ? route('admin.platform.update', $company) : route('admin.platform.store') }}">@csrf @if ($company) @method('PUT') @endif
    <div class="card"><div class="card-body"><div class="row g-3">
        <div class="col-md-6"><label class="form-label req" for="name">Company name</label><input class="form-control" id="name" name="name" value="{{ old('name', $company?->name) }}" required></div>
        <div class="col-md-6"><label class="form-label" for="plan">Plan</label><select class="form-select" id="plan" name="plan_id"><option value="">No plan (everything enabled)</option>@foreach ($plans as $id => $n)<option value="{{ $id }}" @selected(old('plan_id', $company?->plan_id) == $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label req" for="st">Subscription</label><select class="form-select" id="st" name="subscription_status">@foreach (['active', 'trial', 'suspended'] as $s)<option value="{{ $s }}" @selected(old('subscription_status', $company?->subscription_status) === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="ends">Valid until</label><input class="form-control" type="date" id="ends" name="subscription_ends_at" value="{{ old('subscription_ends_at', $company?->subscription_ends_at?->format('Y-m-d')) }}"></div>
        @unless ($company)
            <div class="col-md-4"><label class="form-label req" for="on">Owner name</label><input class="form-control" id="on" name="owner_name" value="{{ old('owner_name') }}" required></div>
            <div class="col-md-4"><label class="form-label req" for="oe">Owner email</label><input class="form-control" type="email" id="oe" name="owner_email" value="{{ old('owner_email') }}" required></div>
            <div class="col-md-4"><label class="form-label req" for="op">Temporary password</label><input class="form-control" type="password" id="op" name="owner_password" required autocomplete="new-password"></div>
        @endunless
    </div></div></div>
    <button class="btn btn-primary">Save</button>
</form>
@endsection

@extends('layouts.admin')
@section('title', 'Companies')
@section('content')
<div class="page-head"><div><h1>Companies (tenants)</h1><p>Each company sees only its own data.</p></div><a class="btn btn-primary" href="{{ route('admin.platform.create') }}"><i class="fa-solid fa-plus me-1"></i>Add company</a></div>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Company</th><th>Plan</th><th>Users</th><th>Subscription</th><th>Valid until</th><th></th></tr></thead>
    <tbody>@foreach ($companies as $c)
        <tr><td class="fw-semibold">{{ $c->name }}</td><td>{{ $c->plan?->name ?? '—' }}</td><td>{{ $c->users_count }}</td><td>@include('partials.status', ['status' => $c->subscription_status])</td><td>{{ $c->subscription_ends_at?->format('d M Y') ?? 'No expiry' }}</td>
            <td class="num"><a class="btn btn-sm btn-light" href="{{ route('admin.platform.edit', $c) }}" aria-label="Edit"><i class="fa-solid fa-pen"></i></a></td></tr>
    @endforeach</tbody>
</table></div></div>
{{ $companies->links() }}
@endsection

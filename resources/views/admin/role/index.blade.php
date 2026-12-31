@extends('layouts.admin')
@section('title', 'Roles & Permissions')
@section('content')
<div class="page-head"><h1>Roles &amp; Permissions</h1>@can('role.create')<a class="btn btn-primary" href="{{ route('admin.role.create') }}"><i class="fa-solid fa-plus me-1"></i>Add role</a>@endcan</div>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Role</th><th>Users</th><th>Permissions</th><th>Status</th><th class="num">Actions</th></tr></thead>
    <tbody>
    @foreach ($roles as $role)
        <tr>
            <td class="fw-semibold">{{ ucwords($role->name) }}</td>
            <td>{{ $role->users_count }}</td>
            <td>{{ $role->name === 'admin' ? 'Full access' : $role->permissions_count }}</td>
            <td>@include('partials.status', ['status' => $role->status ? 'active' : 'inactive'])</td>
            <td class="num">
                @if ($role->name !== 'admin')
                    @can('role.edit')<a class="btn btn-sm btn-light" href="{{ route('admin.role.edit', $role->id) }}" aria-label="Edit"><i class="fa-solid fa-pen"></i></a>@endcan
                    @can('role.delete')<form class="d-inline" method="POST" action="{{ route('admin.role.destroy', $role->id) }}" data-confirm="Delete this role?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" aria-label="Delete"><i class="fa-solid fa-trash"></i></button></form>@endcan
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table></div></div>
@endsection

@extends('layouts.admin')
@section('title', $role ? 'Edit role' : 'Add role')
@section('content')
<div class="page-head"><h1>{{ $role ? 'Edit role' : 'Add role' }}</h1><a class="btn btn-light" href="{{ route('admin.role.index') }}">Back</a></div>
<form method="POST" action="{{ $role ? route('admin.role.update', $role->id) : route('admin.role.store') }}">
    @csrf @if ($role) @method('PUT') @endif
    <div class="card"><div class="card-body"><div class="row g-3">
        <div class="col-md-6"><label class="form-label req" for="name">Role name</label><input class="form-control" id="name" name="name" value="{{ old('name', $role?->name) }}" required></div>
        <div class="col-md-6"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="1">Active</option><option value="0" @selected(! old('status', $role?->status ?? 1))>Inactive</option></select></div>
    </div></div></div>
    <div class="card"><div class="card-header">Permissions</div><div class="table-responsive"><table class="table">
        <thead><tr><th>Module</th>@foreach (\App\Support\Modules::ACTIONS as $action)<th class="text-center">{{ ucfirst($action) }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach (\App\Support\Modules::PERMISSIONS as $module => $label)
            <tr><td>{{ $label }}</td>
                @foreach (\App\Support\Modules::ACTIONS as $action)
                    <td class="text-center"><input class="form-check-input" type="checkbox" name="permissions[]" value="{{ "$module.$action" }}" aria-label="{{ "$label $action" }}"
                        @checked(in_array("$module.$action", old('permissions', $granted))) @disabled(! auth()->user()->can("$module.$action"))></td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table></div></div>
    <button class="btn btn-primary">Save role</button>
</form>
@endsection

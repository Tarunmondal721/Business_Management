@extends('layouts.admin')
@section('title', 'My profile')
@section('content')
<div class="page-head"><h1>My profile</h1></div>
<div class="row g-3">
    <div class="col-lg-6"><form class="card" method="POST" action="{{ route('admin.profile.update') }}">@csrf @method('PUT')
        <div class="card-header">Details &amp; password</div>
        <div class="card-body">
            <div class="mb-3"><label class="form-label req" for="name">Name</label><input class="form-control" id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required></div>
            <div class="mb-3"><label class="form-label req" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required></div>
            <div class="mb-3"><label class="form-label" for="cp">Current password</label><input class="form-control" type="password" id="cp" name="current_password" autocomplete="current-password"></div>
            <div class="mb-3"><label class="form-label" for="np">New password</label><input class="form-control" type="password" id="np" name="password" autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label" for="npc">Confirm new password</label><input class="form-control" type="password" id="npc" name="password_confirmation" autocomplete="new-password"></div>
            <button class="btn btn-primary">Save</button>
        </div>
    </form></div>
    <div class="col-lg-6"><div class="card">
        <div class="card-header">API access tokens</div>
        <div class="card-body">
            <p class="text-secondary">For mobile apps and integrations. Send as <code>Authorization: Bearer &lt;token&gt;</code> to <code>/api/v1/…</code></p>
            @if (session('token'))<div class="alert alert-warning">Copy this token now; it will not be shown again:<br><code class="user-select-all">{{ session('token') }}</code></div>@endif
            <form class="d-flex gap-2 mb-3" method="POST" action="{{ route('admin.token.store') }}">@csrf<input class="form-control" name="name" placeholder="Token name" aria-label="Token name" required><button class="btn btn-outline-primary text-nowrap">Create token</button></form>
            @foreach ($tokens as $t)
                <div class="d-flex justify-content-between align-items-center border-top py-2"><span>{{ $t->name }} <span class="small text-secondary">last used {{ $t->last_used_at?->diffForHumans() ?? 'never' }}</span></span>
                    <form method="POST" action="{{ route('admin.token.destroy', $t->id) }}" data-confirm="Revoke this token?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger">Revoke</button></form></div>
            @endforeach
        </div>
    </div></div>
</div>
@endsection

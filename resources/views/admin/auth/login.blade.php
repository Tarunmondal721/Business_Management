@extends('layouts.auth')
@section('title', 'Sign in')
@section('content')
<form method="POST" action="{{ route('admin.login.submit') }}">
    @csrf
    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
    <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
    <div class="d-flex justify-content-between mb-3">
        <label class="form-check mb-0"><input class="form-check-input" type="checkbox" name="remember" value="1"> Remember me</label>
        <a href="{{ route('admin.forgot.password') }}">Forgot password?</a>
    </div>
    <button class="btn btn-primary w-100">Sign in</button>
</form>
@endsection

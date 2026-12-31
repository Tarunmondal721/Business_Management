@extends('layouts.auth')
@section('title', 'Reset password')
@section('content')
<form method="POST" action="{{ route('admin.reset-password.submit') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="{{ old('email', $email) }}" required></div>
    <div class="mb-3"><label class="form-label" for="password">New password</label><input class="form-control" type="password" id="password" name="password" required autocomplete="new-password"></div>
    <div class="mb-3"><label class="form-label" for="password_confirmation">Confirm password</label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
    <button class="btn btn-primary w-100">Reset password</button>
</form>
@endsection

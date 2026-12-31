@extends('layouts.auth')
@section('title', 'Forgot password')
@section('content')
<form method="POST" action="{{ route('admin.forgot.password.email') }}">
    @csrf
    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" required autofocus></div>
    <button class="btn btn-primary w-100 mb-3">Send reset link</button>
    <div class="text-center"><a href="{{ route('admin.login') }}">Back to sign in</a></div>
</form>
@endsection

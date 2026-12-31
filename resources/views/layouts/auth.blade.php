<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="{{ asset('assets/css/app-theme.css') }}">
</head>
<body>
<div class="auth">
    <div class="card">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="fa-solid fa-fish-fins fa-2x" style="color:var(--brand)"></i>
                <h1 class="h5 mt-2 mb-0 fw-bold">{{ config('app.name') }}</h1>
                <div class="text-secondary">@yield('title')</div>
            </div>
            @include('partials.flash')
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>

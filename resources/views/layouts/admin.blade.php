@php
    $user = auth()->user();
    $company = $user->company;
    $alertCount = count(app(\App\Services\Alerts::class)->all());
    $on = fn (string $module) => \App\Support\Modules::enabled($module);
    // [label, icon, route, active pattern, permission, module]
    $menu = [
        '' => [['Dashboard', 'fa-gauge-high', 'admin.dashboard', 'admin.dashboard', null, null]],
        'Trade' => [
            ['Purchases', 'fa-cart-arrow-down', 'admin.purchase.index', 'admin.purchase.*', 'purchase.view', 'purchase'],
            ['Sales', 'fa-cash-register', 'admin.sale.index', 'admin.sale.*', 'sale.view', 'sale'],
            [\Illuminate\Support\Str::plural(\App\Support\Modules::agentSaleName()), 'fa-truck-fast', 'admin.selling.index', 'admin.selling.*', 'selling.view', 'selling'],
            ['Daily Rates', 'fa-tags', 'admin.rate.index', 'admin.rate.*', 'rate.view', null],
        ],
        'Stock' => [
            ['Stock on Hand', 'fa-boxes-stacked', 'admin.inventory.index', ['admin.inventory.index', 'admin.inventory.movements'], 'inventory.view', 'inventory'],
            ['Wastage & Adjustments', 'fa-trash-can', 'admin.inventory.adjustments', 'admin.inventory.adjustments', 'inventory.view', 'inventory'],
            ['Cold Storage', 'fa-snowflake', 'admin.storage.index', ['admin.storage.*', 'admin.inventory.temperatures'], 'inventory.view', 'inventory'],
        ],
        'Money' => [
            ['Payments & Receipts', 'fa-money-bill-transfer', 'admin.payment.index', ['admin.payment.*', 'admin.party.*'], 'payment.view', null],
            ['Expenses & Income', 'fa-receipt', 'admin.expense.index', 'admin.expense.*', 'expense.view', null],
            ['Reports', 'fa-chart-column', 'admin.report.index', 'admin.report.*', 'report.view', null],
        ],
        'Contacts' => [
            ['Market Agents', 'fa-handshake', 'admin.seller-user.index', 'admin.seller-user.*', 'seller_user.view', null],
            ['Customers', 'fa-users', 'admin.buyer-user.index', 'admin.buyer-user.*', 'buyer_user.view', 'sale'],
            ['Suppliers', 'fa-anchor', 'admin.supplier.index', 'admin.supplier.*', 'supplier.view', null],
        ],
        'Operations' => [
            ['Fish Varieties', 'fa-fish', 'admin.fish.index', 'admin.fish.*', 'fish.view', null],
            ['Deliveries', 'fa-route', 'admin.delivery.index', 'admin.delivery.*', 'vehicle.view', 'vehicle'],
            ['Vehicles', 'fa-truck', 'admin.vehicle.index', 'admin.vehicle.*', 'vehicle.view', 'vehicle'],
            ['Employees', 'fa-id-badge', 'admin.employee.index', 'admin.employee.*', 'employee.view', 'employee'],
            ['Attendance', 'fa-calendar-check', 'admin.attendance', 'admin.attendance', 'employee.view', 'employee'],
            ['Salary', 'fa-wallet', 'admin.salary', 'admin.salary', 'employee.view', 'employee'],
        ],
        'Administration' => [
            ['Users', 'fa-user-gear', 'admin.user.index', 'admin.user.*', 'user.view', null],
            ['Roles & Permissions', 'fa-shield-halved', 'admin.role.index', 'admin.role.*', 'role.view', null],
            ['Branches', 'fa-code-branch', 'admin.branch.index', 'admin.branch.*', 'branch.view', null],
            ['Company Settings', 'fa-gear', 'admin.settings', 'admin.settings', 'setting.view', null],
            ['Audit Log', 'fa-clock-rotate-left', 'admin.audit', 'admin.audit', 'audit.view', null],
        ],
        'SaaS Platform' => [
            ['Companies', 'fa-building', 'admin.platform.index', 'admin.platform.*', 'platform', null],
            ['Plans', 'fa-layer-group', 'admin.plan.index', 'admin.plan.*', 'platform', null],
        ],
    ];
    // Delivery needs both direct sales and transport.
    if (! $on('sale')) {
        $menu['Operations'] = array_filter($menu['Operations'], fn ($i) => $i[2] !== 'admin.delivery.index');
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ $company->name }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="{{ asset('assets/css/app-theme.css') }}?v={{ filemtime(public_path('assets/css/app-theme.css')) }}">
</head>
<body>
<aside class="sidebar">
    <div class="brand">
        @if ($company->logo)<img src="{{ asset('storage/company/'.$company->logo) }}" alt="">@else<i class="fa-solid fa-fish-fins"></i>@endif
        <span>{{ $company->name }}</span>
    </div>
    <nav aria-label="Main">
        @foreach ($menu as $group => $items)
            @php $visible = array_filter($items, fn ($i) => (! $i[4] || $user->can($i[4])) && (! $i[5] || $on($i[5]))); @endphp
            @if ($visible)
                @if ($group)<div class="nav-group">{{ $group }}</div>@endif
                @foreach ($visible as [$label, $icon, $route, $pattern])
                    <a class="item {{ request()->routeIs(...(array) $pattern) ? 'active' : '' }}" href="{{ route($route) }}"><i class="fa-solid {{ $icon }}"></i>{{ $label }}</a>
                @endforeach
            @endif
        @endforeach
    </nav>
</aside>
<div class="overlay" data-toggle-sidebar></div>
<div class="main">
    <header class="topbar">
        <button class="btn btn-light d-lg-none" type="button" data-toggle-sidebar aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
        <div class="text-secondary small d-none d-sm-block">{{ now()->format('l, d M Y') }}</div>
        <div class="ms-auto d-flex align-items-center gap-2">
            <a class="btn btn-light position-relative" href="{{ route('admin.alerts') }}" aria-label="Alerts">
                <i class="fa-regular fa-bell"></i>
                @if ($alertCount)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $alertCount }}</span>@endif
            </a>
            <a class="btn btn-light d-flex align-items-center gap-2" href="{{ route('admin.profile') }}">
                <img src="{{ $user->photo_url }}" alt="" width="24" height="24" class="rounded-circle">
                <span class="d-none d-md-inline">{{ $user->name }}</span>
            </a>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn btn-light" title="Log out" aria-label="Log out"><i class="fa-solid fa-right-from-bracket"></i></button></form>
        </div>
    </header>
    <main class="content">
        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script src="{{ asset('assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}"></script>
@stack('scripts')
</body>
</html>

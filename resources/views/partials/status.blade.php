@php
    $map = ['completed' => 'ok', 'settled' => 'ok', 'delivered' => 'ok', 'active' => 'ok', 'paid' => 'ok',
        'order' => 'info', 'arrived' => 'info', 'trial' => 'info', 'dispatched' => 'warn', 'pending' => 'warn', 'partial' => 'warn',
        'cancelled' => 'bad', 'unpaid' => 'bad', 'suspended' => 'bad'];
@endphp
<span class="badge-soft {{ $map[$status] ?? '' }}">{{ ucfirst($status) }}</span>

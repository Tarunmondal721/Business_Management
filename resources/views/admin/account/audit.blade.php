@extends('layouts.admin')
@section('title', 'Audit log')
@section('content')
<div class="page-head"><h1>Audit log</h1></div>
<div class="card">
    <div class="card-header"><form class="filters" method="GET">
        <select class="form-select" name="type" aria-label="Record type"><option value="">All records</option>@foreach ($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ \Illuminate\Support\Str::headline($t) }}</option>@endforeach</select>
        <select class="form-select" name="user" aria-label="User"><option value="">All users</option>@foreach ($users as $id => $n)<option value="{{ $id }}" @selected(request('user') == $id)>{{ $n }}</option>@endforeach</select>
        <button class="btn btn-outline-primary">Filter</button>
    </form></div>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Record</th><th>Changes</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr><td class="text-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td><td>{{ $log->user?->name ?? 'System' }}<div class="small text-secondary">{{ $log->ip_address }}</div></td><td>{{ ucfirst($log->event) }}</td>
                <td class="text-nowrap">{{ \Illuminate\Support\Str::headline($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                <td><details><summary class="small">Show</summary><div class="small text-break" style="max-width:480px">@foreach ((array) $log->new_values as $k => $v)<div><span class="text-secondary">{{ $k }}:</span> @if (isset($log->old_values[$k]))<del>{{ is_array($log->old_values[$k]) ? json_encode($log->old_values[$k]) : $log->old_values[$k] }}</del> → @endif{{ is_array($v) ? json_encode($v) : $v }}</div>@endforeach</div></details></td></tr>
        @empty
            <tr><td colspan="5" class="empty">No activity recorded.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
{{ $logs->links() }}
@endsection

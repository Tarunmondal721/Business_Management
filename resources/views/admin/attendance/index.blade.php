@extends('layouts.admin')
@section('title', 'Attendance')
@section('content')
<div class="page-head"><h1>Attendance</h1><form class="filters" method="GET"><input class="form-control" type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" aria-label="Date" onchange="this.form.submit()"></form></div>
<form method="POST" action="{{ route('admin.attendance.save') }}">
    @csrf <input type="hidden" name="date" value="{{ $date }}">
    <div class="card"><div class="table-responsive"><table class="table">
        <thead><tr><th>Employee</th><th>Status</th><th class="num">Days this month</th></tr></thead>
        <tbody>
        @forelse ($employees as $e)
            <tr><td><div class="fw-semibold">{{ $e->name }}</div><div class="small text-secondary">{{ $e->designation }}</div></td>
                <td><select class="form-select" name="status[{{ $e->id }}]" aria-label="{{ $e->name }}"><option value="">Not marked</option>@foreach (['present' => 'Present', 'half' => 'Half day', 'absent' => 'Absent', 'leave' => 'Leave'] as $k => $v)<option value="{{ $k }}" @selected(($marked[$e->id] ?? '') === $k)>{{ $v }}</option>@endforeach</select></td>
                <td class="num">{{ $month[$e->id] ?? 0 }}</td></tr>
        @empty
            <tr><td colspan="3" class="empty">Add employees first.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
    @can('employee.edit')@if ($employees->isNotEmpty())<button class="btn btn-primary">Save attendance</button>@endif @endcan
</form>
@endsection

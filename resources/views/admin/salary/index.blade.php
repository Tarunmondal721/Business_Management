@extends('layouts.admin')
@section('title', 'Salary')
@section('content')
<div class="page-head"><div><h1>Salary</h1><p>{{ $month->format('F Y') }} · Earned {{ money($rows->sum('earned')) }} · Paid {{ money($rows->sum('paid')) }}</p></div>
    <form class="filters" method="GET"><input class="form-control" type="month" name="month" value="{{ $month->format('Y-m') }}" max="{{ today()->format('Y-m') }}" aria-label="Month" onchange="this.form.submit()"></form>
</div>
<div class="card"><div class="table-responsive"><table class="table">
    <thead><tr><th>Employee</th><th>Pay</th><th class="num">Days present</th><th class="num">Absent</th><th class="num">Salary earned</th><th class="num">Paid</th><th class="num">Still due</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $row)
        @php $e = $row['employee']; @endphp
        <tr>
            <td><div class="fw-semibold">{{ $e->name }}</div><div class="small text-secondary">{{ $e->designation }}</div></td>
            <td>{{ money($e->salary) }} / {{ $e->salary_type === 'daily' ? 'day' : 'month' }}</td>
            <td class="num">{{ $row['worked'] }}</td>
            <td class="num">{{ $row['absent'] }}</td>
            <td class="num">{{ money($row['earned']) }}</td>
            <td class="num">{{ money($row['paid']) }}</td>
            <td class="num fw-semibold">@if ($row['due'] < 0)<span class="text-danger">{{ money(-$row['due']) }} extra paid</span>@else{{ money($row['due']) }}@endif</td>
            <td class="text-end">@can('expense.create')@if ($row['due'] > 0)<a class="btn btn-sm btn-outline-primary" href="{{ route('admin.expense.create', ['employee_id' => $e->id, 'category' => 'Salary', 'amount' => $row['due']]) }}">Pay</a>@endif @endcan</td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty">Add employees first.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
<p class="small text-secondary">Daily wage: wage × days present (half day = 0.5). Monthly: full salary less one day's pay for each absent day (half for a half day) and for days before joining. Leave and unmarked days are paid. "Paid" is every expense recorded against the employee in this month.</p>
@endsection

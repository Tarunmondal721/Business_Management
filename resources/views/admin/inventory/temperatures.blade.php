@extends('layouts.admin')
@section('title', 'Temperature log')
@section('content')
<div class="page-head"><h1>Cold storage temperature log</h1><a class="btn btn-light" href="{{ route('admin.storage.index') }}">Storage locations</a></div>
@can('inventory.create')
<form class="card" method="POST" action="{{ route('admin.inventory.temperatures.store') }}">
    @csrf
    <div class="card-body"><div class="row g-3 align-items-end">
        <div class="col-md-3"><label class="form-label req" for="loc">Location</label><select class="form-select" id="loc" name="storage_location_id">@foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label req" for="t">Temperature °C</label><input class="form-control" type="number" step="0.1" id="t" name="temperature" required></div>
        <div class="col-md-3"><label class="form-label req" for="at">Recorded at</label><input class="form-control" type="datetime-local" id="at" name="recorded_at" value="{{ now()->format('Y-m-d\TH:i') }}" required></div>
        <div class="col-md-3"><label class="form-label" for="note">Note</label><input class="form-control" id="note" name="note"></div>
        <div class="col-md-1"><button class="btn btn-primary w-100">Add</button></div>
    </div></div>
</form>
@endcan
<div class="card"><div class="table-responsive"><table class="table">
    <thead><tr><th>Recorded</th><th>Location</th><th class="num">°C</th><th>Note</th></tr></thead>
    <tbody>
    @forelse ($logs as $log)
        @php $s = $log->location; $bad = ($s?->max_temp !== null && $log->temperature > $s->max_temp) || ($s?->min_temp !== null && $log->temperature < $s->min_temp); @endphp
        <tr><td>{{ $log->recorded_at->format('d M Y H:i') }}</td><td>{{ $s?->name }}</td><td class="num"><span class="badge-soft {{ $bad ? 'bad' : 'ok' }}">{{ $log->temperature }}</span></td><td>{{ $log->note }}</td></tr>
    @empty
        <tr><td colspan="4" class="empty">No readings yet.</td></tr>
    @endforelse
    </tbody>
</table></div></div>
{{ $logs->links() }}
@endsection

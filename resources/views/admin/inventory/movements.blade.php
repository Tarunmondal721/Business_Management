@extends('layouts.admin')
@section('title', 'Stock movements')
@section('content')
<div class="page-head"><h1>Stock movement history</h1><a class="btn btn-light" href="{{ route('admin.inventory.index') }}">Back</a></div>
<div class="card">
    <div class="card-header"><form class="filters" method="GET"><select class="form-select" name="fish" aria-label="Fish"><option value="">All fish</option>@foreach ($fish as $f)<option value="{{ $f->id }}" @selected(request('fish') == $f->id)>{{ $f->name }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter</button></form></div>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Date</th><th>Fish</th><th>Storage</th><th>Source</th><th class="num">In</th><th class="num">Out</th></tr></thead>
        <tbody>
        @forelse ($movements as $m)
            <tr><td>{{ $m->moved_on->format('d M Y') }}</td><td>{{ $m->lot?->fish?->name }}</td><td>{{ $m->lot?->location?->name }}</td><td>{{ ucfirst($m->source_type) }}</td>
                <td class="num">{{ $m->qty > 0 ? kg($m->qty) : '' }}</td><td class="num">{{ $m->qty < 0 ? kg(-$m->qty) : '' }}</td></tr>
        @empty
            <tr><td colspan="6" class="empty">No movements yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
{{ $movements->links() }}
@endsection

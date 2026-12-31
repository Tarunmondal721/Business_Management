@extends('layouts.admin')
@section('title', $title)
@section('content')
<div class="page-head">
    <div><h1>{{ $title }}</h1></div>
    <div class="d-flex gap-2 flex-wrap">
        @if ($route === 'admin.storage')
            <a class="btn btn-outline-primary" href="{{ route('admin.inventory.temperatures') }}"><i class="fa-solid fa-temperature-half me-1"></i>Temperature log</a>
        @endif
        @can("$permission.create")<a class="btn btn-primary" href="{{ route("$route.create") }}"><i class="fa-solid fa-plus me-1"></i>Add {{ strtolower($singular) }}</a>@endcan
    </div>
</div>
<div class="card">
    <div class="card-header">
        <form class="filters" method="GET">
            <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Search…" aria-label="Search">
            <button class="btn btn-outline-primary">Search</button>
        </form>
        <span class="text-secondary small">{{ $records->total() }} record(s)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr>@foreach ($columns as $column)<th>{{ $column->label }}</th>@endforeach<th class="num">Actions</th></tr></thead>
            <tbody>
            @forelse ($records as $record)
                <tr>
                    @foreach ($columns as $column)
                        <td>
                            @if ($column->type === 'image')
                                @if ($record->getAttributes()[$column->name] ?? null)<img class="thumb" src="{{ asset('storage/'.$imageFolder.'/'.$record->getAttributes()[$column->name]) }}" alt="">@else<span class="thumb d-inline-grid align-items-center text-center text-secondary"><i class="fa-regular fa-image"></i></span>@endif
                            @elseif ($column->name === 'status')
                                @include('partials.status', ['status' => $record->status ? 'active' : 'inactive'])
                            @elseif ($column->format)
                                {{ ($column->format)($record) }}
                            @else
                                {{ $record->{$column->name} }}
                            @endif
                        </td>
                    @endforeach
                    <td class="num">
                        @foreach ($actions($record) as [$label, $icon, $url])
                            <a class="btn btn-sm btn-light" href="{{ $url }}" title="{{ $label }}" aria-label="{{ $label }}"><i class="fa-solid {{ $icon }}"></i></a>
                        @endforeach
                        @can("$permission.edit")<a class="btn btn-sm btn-light" href="{{ route("$route.edit", $record->id) }}" title="Edit" aria-label="Edit"><i class="fa-solid fa-pen"></i></a>@endcan
                        @can("$permission.delete")
                            <form class="d-inline" method="POST" action="{{ route("$route.destroy", $record->id) }}" data-confirm="Delete this {{ strtolower($singular) }}?">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger" title="Delete" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 1 }}" class="empty">Nothing here yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $records->links() }}
@endsection

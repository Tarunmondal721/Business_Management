@extends('layouts.admin')
@section('title', 'Alerts')
@section('content')
<div class="page-head"><h1>Alerts &amp; reminders</h1></div>
<div class="card"><div class="list-group list-group-flush">
    @forelse ($alerts as $a)
        <a class="list-group-item list-group-item-action d-flex gap-3 align-items-center py-3" href="{{ $a['url'] }}"><i class="fa-solid {{ $a['icon'] }} text-{{ $a['level'] }}"></i><span>{{ $a['text'] }}</span></a>
    @empty
        <div class="empty">All clear.</div>
    @endforelse
</div></div>
@endsection

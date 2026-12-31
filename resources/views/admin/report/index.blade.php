@extends('layouts.admin')
@section('title', 'Reports')
@section('content')
<div class="page-head"><h1>Reports</h1></div>
<div class="row g-3">
    @foreach ($reports as $key => [$name, $icon, $text])
        <div class="col-md-6 col-xl-3"><a class="card stat h-100 text-reset" href="{{ route('admin.report.show', $key) }}"><span class="ico"><i class="fa-solid {{ $icon }}"></i></span><span><span class="fw-semibold d-block">{{ $name }}</span><small>{{ $text }}</small></span></a></div>
    @endforeach
</div>
@endsection

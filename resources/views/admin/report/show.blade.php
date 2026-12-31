@extends('layouts.admin')
@section('title', $meta[0])
@section('content')
<div class="page-head"><div><h1>{{ $meta[0] }}</h1><p>{{ $dated ? \Illuminate\Support\Carbon::parse($from)->format('d M Y').' – '.\Illuminate\Support\Carbon::parse($to)->format('d M Y') : 'As on '.today()->format('d M Y') }}</p></div>
    <div class="d-flex gap-2 no-print">
        <a class="btn btn-light" href="{{ route('admin.report.index') }}">All reports</a>
        <a class="btn btn-outline-primary" href="{{ route('admin.report.show', [$report, 'export' => 'csv', 'from' => $from, 'to' => $to]) }}"><i class="fa-solid fa-file-csv me-1"></i>CSV</a>
        <button class="btn btn-primary" type="button" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
    </div>
</div>
<div class="card">
    @if ($dated)
        <div class="card-header no-print"><form class="filters" method="GET"><input class="form-control" type="date" name="from" value="{{ $from }}" aria-label="From"><input class="form-control" type="date" name="to" value="{{ $to }}" aria-label="To"><button class="btn btn-outline-primary">Apply</button></form></div>
    @endif
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr>@foreach ($head as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>@foreach ($row as $value)<td @class(['num' => is_float($value)])>{{ is_float($value) ? number_format($value, 2) : $value }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($head) }}" class="empty">No data for this period.</td></tr>
        @endforelse
        </tbody>
        @if ($rows->isNotEmpty() && $report !== 'profit-loss')
            <tfoot><tr>
                @foreach ($head as $i => $h)
                    @php $summable = is_float($rows->first()[$i]) && $report !== 'outstanding'; @endphp
                    <td @class(['num' => $summable])>{{ $i === 0 ? 'Total' : ($summable ? number_format($rows->sum($i), 2) : '') }}</td>
                @endforeach
            </tr></tfoot>
        @endif
    </table></div>
</div>
@endsection

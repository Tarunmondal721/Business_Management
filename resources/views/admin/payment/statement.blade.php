@extends('layouts.admin')
@section('title', 'Statement - '.$party->name)
@section('content')
<div class="page-head no-print"><h1>Account statement</h1>
    <div class="d-flex gap-2">
        @can('payment.create')<a class="btn btn-outline-primary" href="{{ route('admin.payment.create', ['party_type' => $type, 'party_id' => $party->id]) }}">Record payment</a>@endcan
        <button class="btn btn-primary" type="button" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
    </div>
</div>
<div class="card"><div class="card-body">
    @include('partials.letterhead', ['heading' => 'Statement', 'number' => $party->name, 'date' => 'As on '.today()->format('d M Y')])
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Date</th><th>Reference</th><th>Particulars</th><th class="num">Billed</th><th class="num">Settled</th><th class="num">Balance</th></tr></thead>
        <tbody>
            @php $balance = (float) $party->opening_balance; @endphp
            <tr><td></td><td></td><td>Opening balance</td><td></td><td></td><td class="num">{{ money($balance) }}</td></tr>
            @foreach ($rows as $row)
                @php $balance += $row['bill'] - $row['paid']; @endphp
                <tr><td>{{ \Illuminate\Support\Carbon::parse($row['date'])->format('d M Y') }}</td><td>{{ $row['ref'] }}</td><td>{{ $row['text'] }}</td>
                    <td class="num">{{ $row['bill'] ? money($row['bill']) : '' }}</td><td class="num">{{ $row['paid'] ? money($row['paid']) : '' }}</td><td class="num">{{ money($balance) }}</td></tr>
            @endforeach
        </tbody>
        <tfoot><tr><td colspan="5">{{ $type === 'supplier' ? 'You owe' : 'Owes you' }} (negative = advance)</td><td class="num">{{ money($balance) }}</td></tr></tfoot>
    </table></div>
</div></div>
@endsection

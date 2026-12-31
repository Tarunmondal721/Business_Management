@include('partials.status', ['status' => $paid + 0.005 >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid')])

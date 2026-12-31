<?php

namespace App\Http\Controllers\Admin;

use App\Models\BuyerUser;
use App\Models\Sale;
use App\Services\TradeService;
use Illuminate\Http\Request;

class SaleController extends TradeController
{
    public function __construct(TradeService $trade)
    {
        parent::__construct($trade);
        $this->model = Sale::class;
        $this->meta = [
            'kind' => 'sale', 'title' => 'Sales', 'singular' => 'Sale', 'route' => 'admin.sale', 'permission' => 'sale',
            'party' => BuyerUser::class, 'partyTable' => 'buyer_users', 'key' => 'buyer_id', 'partyLabel' => 'Customer', 'partyType' => 'buyer',
        ];
    }

    public function deliveries(Request $request)
    {
        $status = $request->query('status');

        return view('admin.delivery.index', [
            'sales' => Sale::with('party', 'vehicle')->where('status', '!=', 'cancelled')->whereNotNull('delivery_status')
                ->when($status, fn ($q) => $q->where('delivery_status', $status))->latest('doc_date')->paginate(20)->withQueryString(),
        ]);
    }

    public function delivery(Request $request, string $id)
    {
        $data = $request->validate(['delivery_status' => 'required|in:pending,dispatched,delivered']);
        Sale::where('status', '!=', 'cancelled')->findOrFail($id)->update($data);

        return back()->with('success', 'Delivery status updated.');
    }
}

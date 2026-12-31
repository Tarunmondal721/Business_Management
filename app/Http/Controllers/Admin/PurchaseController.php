<?php

namespace App\Http\Controllers\Admin;

use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\TradeService;

class PurchaseController extends TradeController
{
    public function __construct(TradeService $trade)
    {
        parent::__construct($trade);
        $this->model = Purchase::class;
        $this->meta = [
            'kind' => 'purchase', 'title' => 'Purchases', 'singular' => 'Purchase', 'route' => 'admin.purchase', 'permission' => 'purchase',
            'party' => Supplier::class, 'partyTable' => 'suppliers', 'key' => 'supplier_id', 'partyLabel' => 'Supplier', 'partyType' => 'supplier',
        ];
    }
}

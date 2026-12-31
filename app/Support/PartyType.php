<?php

namespace App\Support;

use App\Models\BuyerUser;
use App\Models\Departureproduct;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SellerUser;
use App\Models\Supplier;

/**
 * The three kinds of business partner we keep running accounts with.
 * "natural" is the direction money normally flows when settling their bills.
 */
class PartyType
{
    public const ALL = [
        'buyer' => [
            'label' => 'Customer', 'model' => BuyerUser::class, 'document' => Sale::class, 'key' => 'buyer_id',
            'amount' => 'total', 'date' => 'doc_date', 'status' => 'completed', 'natural' => 'in', 'permission' => 'buyer_user',
        ],
        'supplier' => [
            'label' => 'Supplier', 'model' => Supplier::class, 'document' => Purchase::class, 'key' => 'supplier_id',
            'amount' => 'total', 'date' => 'doc_date', 'status' => 'completed', 'natural' => 'out', 'permission' => 'supplier',
        ],
        'seller' => [
            'label' => 'Market Agent', 'model' => SellerUser::class, 'document' => Departureproduct::class, 'key' => 'seller_id',
            'amount' => 'net_amount', 'date' => 'departure_date', 'status' => 'settled', 'natural' => 'in', 'permission' => 'seller_user',
        ],
    ];

    public static function get(string $type): array
    {
        abort_unless(isset(self::ALL[$type]), 404);

        return self::ALL[$type];
    }

    public static function model(string $type): string
    {
        return self::get($type)['model'];
    }

    /** Bills that count towards a party balance (never limited to the user's branch). */
    public static function documents(string $type)
    {
        $config = self::get($type);

        return $config['document']::withoutGlobalScope('branch')->where('status', $config['status']);
    }
}

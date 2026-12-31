<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Services\Accounts;
use App\Support\Field;
use Illuminate\Database\Eloquent\Model;

class BuyerUserController extends PartyController
{
    protected string $model = Models\BuyerUser::class;
    protected string $title = 'Customers';
    protected string $singular = 'Customer';
    protected string $route = 'admin.buyer-user';
    protected string $permission = 'buyer_user';
    protected string $partyType = 'buyer';
    protected array $search = ['name', 'phone', 'buyer_code', 'market_name'];
    protected string $imageFolder = 'buyer_users';

    protected function fields(?Model $record): array
    {
        return [
            Field::make('image', 'Photo', 'image')->rules('nullable|image|mimes:jpg,jpeg,png|max:2048')->col('col-12'),
            Field::make('buyer_code', 'Customer code')->rules('required|string|max:50')->unique('buyer_users')->listed(),
            Field::make('name', 'Name')->rules('required|string|max:255')->listed(),
            Field::make('phone', 'Phone')->rules('required|digits_between:10,15')->listed(),
            Field::make('email', 'Email', 'email')->rules('nullable|email')->unique('buyer_users'),
            Field::make('type', 'Type', 'select')->rules('required|in:agent,wholeseller,retailer,hotel')->listed(fn ($r) => ucfirst($r->type))
                ->options(['wholeseller' => 'Wholesaler', 'agent' => 'Agent', 'retailer' => 'Retailer', 'hotel' => 'Hotel / Restaurant']),
            Field::make('credit_limit', 'Credit limit', 'number')->rules('nullable|numeric|min:0')->default(0)->help('0 = no limit.'),
            Field::make('address', 'Address', 'textarea')->rules('nullable|max:255'),
            Field::make('market_name', 'Market name')->rules('nullable|max:255'),
            Field::make('market_address', 'Market address')->rules('nullable|max:255'),
            $this->openingField(),
            $this->balanceField(),
            $this->statusField(),
        ];
    }
}

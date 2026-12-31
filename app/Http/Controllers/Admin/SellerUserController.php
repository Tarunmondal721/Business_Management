<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Services\Accounts;
use App\Support\Field;
use Illuminate\Database\Eloquent\Model;

class SellerUserController extends PartyController
{
    protected string $model = Models\SellerUser::class;
    protected string $title = 'Market Agents (Sellers)';
    protected string $singular = 'Market agent';
    protected string $route = 'admin.seller-user';
    protected string $permission = 'seller_user';
    protected string $partyType = 'seller';
    protected array $search = ['name', 'phone', 'company_name'];
    protected string $imageFolder = 'seller_users';

    protected function fields(?Model $record): array
    {
        return [
            Field::make('image', 'Photo', 'image')->rules('nullable|image|mimes:jpg,jpeg,png|max:2048')->col('col-12'),
            Field::make('name', 'Name')->rules('required|string|max:255')->listed(),
            Field::make('company_name', 'Firm name')->rules('nullable|max:255')->listed(),
            Field::make('phone', 'Phone')->rules('required|digits_between:10,15')->listed(),
            Field::make('email', 'Email', 'email')->rules('nullable|email')->unique('seller_users'),
            Field::make('commission_percent', 'Commission %', 'number')->rules('nullable|numeric|min:0|max:100')->default(0)->listed(),
            Field::make('address', 'Address', 'textarea')->rules('nullable|max:255'),
            Field::make('country', 'Country / Market')->rules('nullable|max:255'),
            $this->openingField(),
            $this->balanceField(),
            $this->statusField(),
        ];
    }
}

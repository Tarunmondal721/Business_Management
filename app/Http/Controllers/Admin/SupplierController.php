<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Services\Accounts;
use App\Support\Field;
use Illuminate\Database\Eloquent\Model;

class SupplierController extends PartyController
{
    protected string $model = Models\Supplier::class;
    protected string $title = 'Suppliers';
    protected string $singular = 'Supplier';
    protected string $route = 'admin.supplier';
    protected string $permission = 'supplier';
    protected string $partyType = 'supplier';
    protected array $search = ['name', 'phone'];
    protected string $imageFolder = '';

    protected function fields(?Model $record): array
    {
        return [
            Field::make('name', 'Name')->rules('required|string|max:255')->listed(),
            Field::make('type', 'Type', 'select')->rules('nullable|string|max:50')->listed()
                ->options(['' => '-', 'Fisherman / Boat' => 'Fisherman / Boat', 'Fish farm' => 'Fish farm', 'Wholesaler' => 'Wholesaler', 'Ice / Packaging' => 'Ice / Packaging']),
            Field::make('phone', 'Phone')->rules('nullable|digits_between:10,15')->listed(),
            Field::make('email', 'Email', 'email')->rules('nullable|email'),
            Field::make('address', 'Address', 'textarea')->rules('nullable|max:500'),
            $this->openingField(),
            $this->balanceField(),
            $this->statusField(),
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Support\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FishController extends ResourceController
{
    protected string $model = Models\Fish::class;
    protected string $title = 'Fish Varieties';
    protected string $singular = 'Fish';
    protected string $route = 'admin.fish';
    protected string $permission = 'fish';

    protected string $imageFolder = 'fish';
    protected array $search = ['name', 'local_name', 'category'];

    protected function fields(?Model $record): array
    {
        return [
            Field::make('image', 'Photo', 'image')->rules('nullable|image|mimes:jpg,jpeg,png|max:2048')->listed()->col('col-12'),
            Field::make('name', 'Name')->rules('required|string|max:255')->unique('fishs')->listed(),
            Field::make('local_name', 'Local name')->rules('nullable|string|max:255')->listed(),
            Field::make('category', 'Category', 'select')->rules('nullable|string|max:255')->listed()
                ->options(['' => '-', 'Freshwater' => 'Freshwater', 'Sea fish' => 'Sea fish', 'Shellfish' => 'Shellfish', 'Dry fish' => 'Dry fish']),
            Field::make('low_stock_kg', 'Low stock alert (kg)', 'number')->rules('nullable|numeric|min:0')->default(0)->listed(),
            Field::make('shelf_life_days', 'Shelf life (days)', 'number')->rules('nullable|integer|min:1|max:730')->help('Used for expiry alerts.'),
            $this->statusField(),
        ];
    }

    protected function blocker(Model $record): ?string
    {
        $used = $record->lots()->exists()
            || Models\DepartureAndArrivalFish::withTrashed()->where('departure_fish_id', $record->id)->orWhere('arrival_fish_id', $record->id)->exists()
            || Models\PurchaseItem::where('fish_id', $record->id)->exists()
            || Models\SaleItem::where('fish_id', $record->id)->exists()
            || Models\StockAdjustment::withoutGlobalScope('branch')->where('fish_id', $record->id)->exists();

        return $used ? 'This fish has transaction history. Mark it inactive instead.' : null;
    }
}

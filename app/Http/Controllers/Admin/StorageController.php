<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Support\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StorageController extends ResourceController
{
    protected string $model = Models\StorageLocation::class;
    protected string $title = 'Storage & Cold Rooms';
    protected string $singular = 'Storage location';
    protected string $route = 'admin.storage';
    protected string $permission = 'inventory';

    protected function fields(?Model $record): array
    {
        return [
            Field::make('name', 'Name')->rules('required|string|max:255')->unique('storage_locations')->listed(),
            Field::make('type', 'Type', 'select')->rules('required|in:fresh,ice,cold,freezer')->listed(fn ($r) => ucfirst($r->type))
                ->options(['fresh' => 'Fresh tank / floor', 'ice' => 'Ice storage', 'cold' => 'Cold room', 'freezer' => 'Deep freezer']),
            Field::make('branch_id', 'Branch', 'select')->rules(['nullable', $this->ownedExists('branches')])
                ->options(fn () => Models\Branch::orderBy('name')->pluck('name', 'id')->all()),
            Field::make('capacity_kg', 'Capacity (kg)', 'number')->rules('nullable|numeric|min:0')->listed(),
            Field::make('min_temp', 'Min temperature °C', 'number')->rules('nullable|numeric|between:-80,60'),
            Field::make('max_temp', 'Max temperature °C', 'number')->rules('nullable|numeric|between:-80,60')->listed(),
            $this->statusField(),
        ];
    }

    protected function blocker(Model $record): ?string
    {
        return $record->lots()->exists() || Models\Departureproduct::withTrashed()->withoutGlobalScope('branch')->where('storage_location_id', $record->id)->exists()
            ? 'This location has stock history. Mark it inactive instead.' : null;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Support\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VehicleController extends ResourceController
{
    protected string $model = Models\Vehicle::class;
    protected string $title = 'Vehicles & Drivers';
    protected string $singular = 'Vehicle';
    protected string $route = 'admin.vehicle';
    protected string $permission = 'vehicle';

    protected array $search = ['number', 'driver_name'];

    protected function fields(?Model $record): array
    {
        return [
            Field::make('number', 'Vehicle number')->rules('required|string|max:40')->unique('vehicles')->listed(),
            Field::make('type', 'Vehicle type')->rules('nullable|string|max:100')->listed(),
            Field::make('driver_name', 'Driver')->rules('nullable|string|max:255')->listed(),
            Field::make('driver_phone', 'Driver phone')->rules('nullable|digits_between:10,15')->listed(),
            $this->statusField(),
        ];
    }

    protected function blocker(Model $record): ?string
    {
        $used = Models\Departureproduct::withTrashed()->withoutGlobalScope('branch')->where('vehicle_id', $record->id)->exists()
            || Models\Sale::withoutGlobalScope('branch')->where('vehicle_id', $record->id)->exists();

        return $used ? 'This vehicle has trips recorded. Mark it inactive instead.' : null;
    }
}

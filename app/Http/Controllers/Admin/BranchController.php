<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Support\Field;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchController extends ResourceController
{
    protected string $model = Models\Branch::class;
    protected string $title = 'Branches';
    protected string $singular = 'Branch';
    protected string $route = 'admin.branch';
    protected string $permission = 'branch';

    protected function fields(?Model $record): array
    {
        return [
            Field::make('name', 'Name')->rules('required|string|max:255')->unique('branches')->listed(),
            Field::make('code', 'Code')->rules('nullable|string|max:20')->listed(),
            Field::make('phone', 'Phone')->rules('nullable|string|max:20')->listed(),
            Field::make('address', 'Address', 'textarea')->rules('nullable|max:255')->listed(),
            $this->statusField(),
        ];
    }

    protected function persist(Model $record, array $data, Request $request): void
    {
        $limit = Tenant::company()?->plan?->max_branches;
        if (! $record->exists && $limit && Models\Branch::count() >= $limit) {
            abort(403, 'Your plan does not allow more branches.');
        }
        $record->fill($data)->save();
    }

    protected function blocker(Model $record): ?string
    {
        if ($record->is_main) {
            return 'The main branch cannot be deleted.';
        }
        foreach (['users', 'purchases', 'sales', 'departureproducts', 'payments', 'cash_entries', 'storage_locations', 'employees', 'stock_adjustments'] as $table) {
            if (DB::table($table)->where('branch_id', $record->id)->exists()) {
                return 'This branch is in use. Mark it inactive instead.';
            }
        }

        return null;
    }
}

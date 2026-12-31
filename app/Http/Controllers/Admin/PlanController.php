<?php

namespace App\Http\Controllers\Admin;

use App\Models\Company;
use App\Models\Plan;
use App\Support\Field;
use App\Support\Modules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PlanController extends ResourceController
{
    protected string $model = Plan::class;
    protected string $title = 'Subscription Plans';
    protected string $singular = 'Plan';
    protected string $route = 'admin.plan';
    protected string $permission = 'platform';

    protected function fields(?Model $record): array
    {
        return [
            Field::make('name', 'Name')->rules('required|string|max:100')->listed(),
            Field::make('price', 'Monthly price', 'number')->rules('nullable|numeric|min:0')->default(0)->listed(fn ($r) => money($r->price)),
            Field::make('max_users', 'Max users', 'number')->rules('nullable|integer|min:1')->listed()->help('Blank = unlimited.'),
            Field::make('max_branches', 'Max branches', 'number')->rules('nullable|integer|min:1')->listed()->help('Blank = unlimited.'),
            Field::make('modules', 'Included modules', 'checkboxes')->rules('nullable|array')->options(Modules::TOGGLEABLE)->col('col-12'),
        ];
    }

    protected function persist(Model $record, array $data, Request $request): void
    {
        $data['modules'] = array_values(array_intersect($data['modules'] ?? [], array_keys(Modules::TOGGLEABLE)));
        $record->fill($data)->save();
    }

    protected function blocker(Model $record): ?string
    {
        return Company::where('plan_id', $record->id)->exists() ? 'Companies are subscribed to this plan.' : null;
    }
}

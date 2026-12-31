<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Support\Field;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ExpenseController extends ResourceController
{
    protected string $model = Models\CashEntry::class;
    protected string $title = 'Expenses & Other Income';
    protected string $singular = 'Entry';
    protected string $route = 'admin.expense';
    protected string $permission = 'expense';
    protected array $search = ['category', 'notes'];

    protected function query(): Builder
    {
        return Models\CashEntry::query()->orderByDesc('entry_date')->orderByDesc('id');
    }

    protected function fields(?Model $record): array
    {
        $categories = Options::expenseCategories();

        return [
            Field::make('entry_date', 'Date', 'date')->rules('required|date')->default(today()->toDateString())->listed(fn ($r) => $r->entry_date->format('d M Y')),
            Field::make('type', 'Type', 'select')->rules('required|in:expense,income')->options(['expense' => 'Expense', 'income' => 'Income'])->listed(fn ($r) => ucfirst($r->type)),
            Field::make('category', 'Category', 'datalist')->rules('required|string|max:60')->default(request()->query('category'))->options(array_combine($categories, $categories))->listed(),
            Field::make('amount', 'Amount', 'number')->rules('required|numeric|min:0.01')->default(request()->query('amount'))->listed(fn ($r) => money($r->amount)),
            Field::make('method', 'Method', 'select')->rules(['required', 'in:'.implode(',', array_keys(Options::METHODS))])->options(Options::METHODS)->listed(fn ($r) => Options::METHODS[$r->method] ?? $r->method),
            Field::make('vehicle_id', 'Vehicle', 'select')->rules(['nullable', $this->ownedExists('vehicles')])
                ->options(fn () => ['' => '-'] + Models\Vehicle::active()->pluck('number', 'id')->all()),
            Field::make('employee_id', 'Employee (salary / advance)', 'select')->rules(['nullable', $this->ownedExists('employees')])->default(request()->query('employee_id'))
                ->options(fn () => ['' => '-'] + Models\Employee::active()->pluck('name', 'id')->all()),
            Field::make('notes', 'Notes', 'textarea')->rules('nullable|max:500')->listed(),
        ];
    }

    protected function persist(Model $record, array $data, Request $request): void
    {
        if (! $record->exists) {
            $data['created_by'] = auth()->id();
        }
        $record->fill($data)->save();
    }
}

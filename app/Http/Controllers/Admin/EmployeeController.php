<?php

namespace App\Http\Controllers\Admin;

use App\Models;
use App\Support\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EmployeeController extends ResourceController
{
    protected string $model = Models\Employee::class;
    protected string $title = 'Employees';
    protected string $singular = 'Employee';
    protected string $route = 'admin.employee';
    protected string $permission = 'employee';

    protected array $search = ['name', 'phone', 'designation'];

    protected function fields(?Model $record): array
    {
        return [
            Field::make('name', 'Name')->rules('required|string|max:255')->listed(),
            Field::make('phone', 'Phone')->rules('nullable|digits_between:10,15')->listed(),
            Field::make('designation', 'Designation')->rules('nullable|string|max:100')->listed(),
            Field::make('salary_type', 'Pay type', 'select')->rules('required|in:monthly,daily')->options(['monthly' => 'Monthly', 'daily' => 'Daily wage']),
            Field::make('salary', 'Salary / wage', 'number')->rules('nullable|numeric|min:0')->default(0)->listed(fn ($r) => money($r->salary).' / '.($r->salary_type === 'daily' ? 'day' : 'month')),
            Field::make('joined_on', 'Joined on', 'date')->rules('nullable|date'),
            $this->statusField(),
        ];
    }

    protected function blocker(Model $record): ?string
    {
        return Models\CashEntry::withoutGlobalScope('branch')->where('employee_id', $record->id)->exists()
            || Models\Attendance::where('employee_id', $record->id)->exists()
            ? 'This employee has salary or attendance history. Mark them inactive instead.' : null;
    }
}

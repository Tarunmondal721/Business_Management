<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CashEntry;
use App\Models\Employee;
use App\Models\Rate;
use App\Support\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Day-to-day grids: the rate board and staff attendance. */
class OperationsController extends Controller
{
    public function rates(Request $request)
    {
        $date = $this->date($request);

        return view('admin.rate.index', [
            'date' => $date,
            'fish' => Options::fish(),
            'current' => Rate::whereDate('rate_date', $date)->get()->keyBy('fish_id'),
            'previous' => Rate::whereDate('rate_date', '<', $date)->orderBy('rate_date')->get()->keyBy('fish_id'),
        ]);
    }

    public function saveRates(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date',
            'rates' => 'required|array',
            'rates.*.purchase' => 'nullable|numeric|min:0',
            'rates.*.sale' => 'nullable|numeric|min:0',
        ]);
        $allowed = Options::fish()->pluck('id')->flip();

        DB::transaction(function () use ($data, $allowed) {
            foreach ($data['rates'] as $fishId => $rate) {
                if (! isset($allowed[$fishId]) || (($rate['purchase'] ?? null) === null && ($rate['sale'] ?? null) === null)) {
                    continue;
                }
                $record = Rate::where('fish_id', $fishId)->whereDate('rate_date', $data['date'])->first()
                    ?? new Rate(['fish_id' => $fishId, 'rate_date' => $data['date']]);
                $record->fill(['purchase_rate' => $rate['purchase'] ?? 0, 'sale_rate' => $rate['sale'] ?? 0])->save();
            }
        });

        return back()->with('success', 'Rates saved.');
    }

    public function salary(Request $request)
    {
        $input = $request->validate(['month' => 'nullable|date_format:Y-m|before_or_equal:'.today()->format('Y-m')]);
        $month = Carbon::createFromFormat('!Y-m', $input['month'] ?? today()->format('Y-m'));
        $inMonth = fn ($query, string $column) => $query
            ->whereDate($column, '>=', $month->toDateString())
            ->whereDate($column, '<=', $month->copy()->endOfMonth()->toDateString());

        $days = $inMonth(Attendance::query(), 'work_date')
            ->selectRaw('employee_id, status, count(*) as n')->groupBy('employee_id', 'status')->get()
            ->groupBy('employee_id')->map(fn ($rows) => $rows->pluck('n', 'status')->all());
        // Every branch's payments count towards what an employee has already received.
        $paid = $inMonth(CashEntry::withoutGlobalScope('branch')->where('type', 'expense')->whereNotNull('employee_id'), 'entry_date')
            ->selectRaw('employee_id, sum(amount) as total')->groupBy('employee_id')->pluck('total', 'employee_id');

        // Inactive staff still appear for months in which they worked or were paid.
        $rows = Employee::where(fn ($q) => $q->where('status', 1)->orWhereIn('id', $days->keys()->merge($paid->keys())))
            ->orderBy('name')->get()
            ->map(function (Employee $e) use ($month, $days, $paid) {
                $salary = $e->salaryFor($month, $days[$e->id] ?? []);

                return $salary + ['employee' => $e, 'absent' => $days[$e->id]['absent'] ?? 0,
                    'paid' => (float) ($paid[$e->id] ?? 0), 'due' => round($salary['earned'] - ($paid[$e->id] ?? 0), 2)];
            });

        return view('admin.salary.index', ['month' => $month, 'rows' => $rows]);
    }

    public function attendance(Request $request)
    {
        $date = $this->date($request);
        $employees = Employee::active()->orderBy('name')->get();
        $month = Attendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereDate('work_date', '>=', now()->parse($date)->startOfMonth())
            ->whereDate('work_date', '<=', now()->parse($date)->endOfMonth())
            ->get()->groupBy('employee_id')
            ->map(fn ($rows) => $rows->sum(fn ($r) => ['present' => 1, 'half' => 0.5][$r->status] ?? 0));

        return view('admin.attendance.index', [
            'date' => $date, 'employees' => $employees, 'month' => $month,
            'marked' => Attendance::whereDate('work_date', $date)->pluck('status', 'employee_id'),
        ]);
    }

    public function saveAttendance(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date|before_or_equal:today',
            'status' => 'required|array',
            'status.*' => 'nullable|in:present,half,absent,leave',
        ]);
        $employees = Employee::active()->pluck('id')->flip();

        DB::transaction(function () use ($data, $employees) {
            foreach ($data['status'] as $employeeId => $status) {
                if (! $status || ! isset($employees[$employeeId])) {
                    continue;
                }
                $record = Attendance::where('employee_id', $employeeId)->whereDate('work_date', $data['date'])->first()
                    ?? new Attendance(['employee_id' => $employeeId, 'work_date' => $data['date']]);
                $record->fill(['status' => $status])->save();
            }
        });

        return back()->with('success', 'Attendance saved.');
    }

    private function date(Request $request): string
    {
        return $request->validate(['date' => 'nullable|date'])['date'] ?? today()->toDateString();
    }
}

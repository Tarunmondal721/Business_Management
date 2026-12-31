<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Employee extends Model
{
    use BelongsToCompany, BelongsToBranch, Auditable;

    protected $guarded = [];
    protected $casts = ['joined_on' => 'date:Y-m-d'];

    /**
     * Salary earned in one month.
     * Daily wage: wage x days present (half day = 0.5).
     * Monthly: full salary less one day's pay per absent day (half for a half day) and per day
     * before joining. Leave and unmarked days are paid.
     *
     * @param  array<string,int>  $days  attendance count per status
     * @return array{worked: float, unpaid: float, earned: float}
     */
    public function salaryFor(Carbon $month, array $days): array
    {
        $half = $days['half'] ?? 0;
        $worked = ($days['present'] ?? 0) + 0.5 * $half;

        if ($this->salary_type === 'daily') {
            return ['worked' => $worked, 'unpaid' => 0.0, 'earned' => round($worked * $this->salary, 2)];
        }

        $length = $month->daysInMonth;
        $beforeJoining = match (true) {
            ! $this->joined_on || $this->joined_on->lt($month->copy()->startOfMonth()) => 0,
            $this->joined_on->gt($month->copy()->endOfMonth()) => $length,
            default => $this->joined_on->day - 1,
        };
        $unpaid = min($length, ($days['absent'] ?? 0) + 0.5 * $half + $beforeJoining);

        return ['worked' => $worked, 'unpaid' => (float) $unpaid, 'earned' => round($this->salary * ($length - $unpaid) / $length, 2)];
    }

    public function scopeActive($q)
    {
        return $q->where('status', 1);
    }
}

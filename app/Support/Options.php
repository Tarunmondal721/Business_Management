<?php

namespace App\Support;

use App\Models\Fish;
use App\Models\Rate;
use App\Models\StorageLocation;

class Options
{
    public const METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'upi' => 'UPI', 'cheque' => 'Cheque'];

    public const EXPENSE_CATEGORIES = ['Ice', 'Packaging', 'Fuel', 'Transport', 'Labour', 'Salary', 'Electricity', 'Rent', 'Repairs & maintenance', 'Market fees', 'Other'];

    public static function expenseCategories(): array
    {
        $custom = array_filter(array_map('trim', explode(',', (string) Tenant::company()?->setting('expense_categories'))));

        return $custom ?: self::EXPENSE_CATEGORIES;
    }

    public static function fish()
    {
        return Fish::active()->orderBy('name')->get(['id', 'name']);
    }

    public static function storage()
    {
        return StorageLocation::active()->orderBy('name')->get(['id', 'name']);
    }

    /** Latest rate on or before today, per fish. */
    public static function latestRates(): array
    {
        return Rate::whereDate('rate_date', '<=', today())->orderBy('rate_date')->get()->keyBy('fish_id')
            ->map(fn ($r) => ['purchase' => (float) $r->purchase_rate, 'sale' => (float) $r->sale_rate])->all();
    }
}

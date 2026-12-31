<?php

namespace App\Services;

use App\Support\Tenant;
use Illuminate\Support\Facades\DB;

/** Gap-free per-company document numbers. */
class Sequence
{
    public static function next(string $prefix): string
    {
        return DB::transaction(function () use ($prefix) {
            $key = ['company_id' => Tenant::id(), 'key' => $prefix];
            DB::table('sequences')->insertOrIgnore($key + ['last_number' => 0]);
            $number = DB::table('sequences')->where($key)->lockForUpdate()->value('last_number') + 1;
            DB::table('sequences')->where($key)->update(['last_number' => $number]);

            return $prefix.'-'.str_pad((string) $number, 5, '0', STR_PAD_LEFT);
        });
    }
}

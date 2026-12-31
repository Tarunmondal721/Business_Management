<?php

use App\Support\Tenant;

if (! function_exists('money')) {
    /** Indian digit grouping: ₹12,34,567.50 */
    function money($amount): string
    {
        $amount = round((float) $amount, 2);
        [$int, $dec] = explode('.', number_format(abs($amount), 2, '.', ''));
        if (strlen($int) > 3) {
            $int = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3)).','.substr($int, -3);
        }

        return ($amount < 0 ? '-' : '').(Tenant::company()?->currency_symbol ?? '₹').$int.'.'.$dec;
    }
}

if (! function_exists('kg')) {
    function kg($weight): string
    {
        return number_format((float) $weight, 2).' kg';
    }
}

<?php

namespace App\Support;

/**
 * Single source of truth for permissions and toggleable modules.
 */
class Modules
{
    public const ACTIONS = ['view', 'create', 'edit', 'delete'];

    /** permission prefix => label */
    public const PERMISSIONS = [
        'fish' => 'Fish Varieties',
        'rate' => 'Daily Rates',
        'supplier' => 'Suppliers',
        'buyer_user' => 'Customers',
        'seller_user' => 'Market Agents',
        'purchase' => 'Purchases & Purchase Orders',
        'sale' => 'Sales & Sales Orders',
        'selling' => 'Consignments',
        'inventory' => 'Stock, Storage & Wastage',
        'payment' => 'Payments & Receipts',
        'expense' => 'Expenses & Income',
        'vehicle' => 'Vehicles & Delivery',
        'employee' => 'Employees & Attendance',
        'report' => 'Reports',
        'user' => 'Users',
        'role' => 'Roles',
        'branch' => 'Branches',
        'setting' => 'Company Settings',
        'audit' => 'Audit Log',
    ];

    /** Modules a company (or its plan) can switch off. */
    public const TOGGLEABLE = [
        'purchase' => 'Purchases',
        'sale' => 'Direct Sales',
        'selling' => 'Consignments',
        'inventory' => 'Stock & Cold Storage',
        'vehicle' => 'Transport',
        'employee' => 'Employees',
    ];

    /** A company that doesn't sell directly knows its agent consignments simply as "sales". */
    public static function agentSaleName(): string
    {
        return self::enabled('sale') ? 'Consignment' : 'Sale';
    }

    public static function allPermissions(): array
    {
        $names = [];
        foreach (array_keys(self::PERMISSIONS) as $module) {
            foreach (self::ACTIONS as $action) {
                $names[] = "$module.$action";
            }
        }

        return $names;
    }

    public static function enabled(string $module): bool
    {
        if (! array_key_exists($module, self::TOGGLEABLE)) {
            return true;
        }

        $company = Tenant::company();

        return ! $company || $company->hasModule($module);
    }

    /** Default roles created for every new company. "admin" is the owner and implicitly has everything. */
    public static function defaultRoles(): array
    {
        $all = fn (string ...$modules) => collect($modules)
            ->flatMap(fn ($m) => array_map(fn ($a) => "$m.$a", self::ACTIONS))->all();
        $view = fn (string ...$modules) => array_map(fn ($m) => "$m.view", $modules);

        return [
            'admin' => self::allPermissions(),
            'manager' => $all('fish', 'rate', 'supplier', 'buyer_user', 'seller_user', 'purchase', 'sale', 'selling', 'inventory', 'payment', 'expense', 'vehicle', 'employee', 'report'),
            'accountant' => [...$all('payment', 'expense'), ...$view('purchase', 'sale', 'selling', 'supplier', 'buyer_user', 'seller_user', 'report')],
            'store keeper' => [...$all('inventory'), ...$view('fish', 'purchase', 'selling'), 'purchase.create'],
            'sales staff' => [...$view('fish', 'rate', 'inventory', 'buyer_user', 'sale'), 'sale.create', 'buyer_user.create'],
        ];
    }
}

<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar;

/**
 * Resolves the company (tenant) every business query is scoped to.
 */
class Tenant
{
    private static ?int $override = null;

    /** @var array<int, Company> */
    private static array $companies = [];

    public static function id(): ?int
    {
        if (self::$override !== null) {
            return self::$override;
        }

        // hasUser() avoids recursing into the session guard while it loads the user.
        return Auth::hasUser() ? Auth::user()->company_id : null;
    }

    public static function set(?int $companyId): void
    {
        self::$override = $companyId;
        app(PermissionRegistrar::class)->setPermissionsTeamId($companyId);
    }

    public static function flush(): void
    {
        self::$override = null;
        self::$companies = [];
    }

    public static function company(): ?Company
    {
        $id = self::id();

        return $id ? (self::$companies[$id] ??= Company::find($id)) : null;
    }

    /** Restricted branch of the current user, or null when they may see every branch. */
    public static function branchId(): ?int
    {
        if (! Auth::hasUser() || Auth::user()->isOwner()) {
            return null;
        }

        return Auth::user()->branch_id;
    }
}

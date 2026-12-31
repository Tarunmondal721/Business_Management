<?php

namespace Tests;

use App\Models\Company;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Tenant::flush();
    }

    protected function seedOwner(): User
    {
        $this->seed();
        $this->owner = User::firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->company_id);

        return $this->owner;
    }

    /** Drop per-request caches so the next request behaves like a fresh one. */
    protected function actingFresh(User $user): static
    {
        Tenant::flush();

        return $this->actingAs($user->fresh());
    }
}

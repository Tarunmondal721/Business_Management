<?php

namespace Tests\Feature;

use App\Models\Fish;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Provisioner;
use App\Support\Tenant;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        $record = Role::where('name', $role)->where('company_id', $this->owner->company_id)->firstOrFail();
        $user = User::create(['name' => $role, 'email' => str_replace(' ', '', $role).'@test.local', 'password' => 'Secret123', 'phone' => '1', 'status' => 1,
            'company_id' => $this->owner->company_id, 'role_id' => $record->id, 'role_name' => $role]);
        $user->assignRole($record);

        return $user;
    }

    public function test_guests_cannot_reach_the_dashboard(): void
    {
        $this->seedOwner();
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    }

    public function test_login_and_logout(): void
    {
        $this->seedOwner();
        $this->owner->update(['password' => 'Secret123']);
        $this->post('/admin/login', ['email' => $this->owner->email, 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $this->owner->email, 'password' => 'Secret123'])->assertRedirect(route('admin.dashboard'));
        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_password_reset_works_and_does_not_reveal_accounts(): void
    {
        Notification::fake();
        $this->seedOwner();
        $this->post('/admin/forgot-password', ['email' => 'nobody@test.local'])->assertSessionHas('success');
        $this->post('/admin/forgot-password', ['email' => $this->owner->email])->assertSessionHas('success');
        Notification::assertSentTo($this->owner, ResetPassword::class, function ($n) {
            $this->post('/admin/reset-password', ['token' => $n->token, 'email' => $this->owner->email, 'password' => 'Newpass123', 'password_confirmation' => 'Newpass123'])
                ->assertRedirect(route('admin.login'));

            return true;
        });
        $this->assertTrue(Hash::check('Newpass123', $this->owner->fresh()->password));
    }

    public function test_editing_a_user_without_a_password_keeps_the_password(): void
    {
        $this->seedOwner();
        $user = $this->staff('manager');
        $this->actingFresh($this->owner)->put(route('admin.user.update', $user->id), [
            'name' => 'Renamed', 'email' => $user->email, 'phone' => '2', 'role_name' => 'manager', 'status' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Secret123', $user->fresh()->password));
    }

    public function test_roles_limit_access_and_cannot_escalate(): void
    {
        $this->seedOwner();
        $sales = $this->staff('sales staff');
        $this->actingFresh($sales)->get(route('admin.user.index'))->assertForbidden();
        $this->get(route('admin.sale.create'))->assertOk();
        $this->get(route('admin.purchase.index'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertOk();

        $hr = Role::create(['name' => 'hr', 'guard_name' => 'web', 'company_id' => $this->owner->company_id]);
        $hr->syncPermissions(['user.view', 'user.create', 'role.view', 'role.create']);
        $user = $this->staff('hr');
        $this->actingFresh($user)->post(route('admin.user.store'), [
            'name' => 'x', 'email' => 'x@test.local', 'phone' => '1', 'role_name' => 'admin', 'status' => 1,
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertSessionHasErrors('role_name');
        // Cannot hand out, or take over, a role stronger than their own.
        $this->post(route('admin.user.store'), [
            'name' => 'y', 'email' => 'y@test.local', 'phone' => '1', 'role_name' => 'manager', 'status' => 1,
            'password' => 'Secret123', 'password_confirmation' => 'Secret123',
        ])->assertSessionHasErrors('role_name');
        $this->get(route('admin.user.edit', $sales->id))->assertForbidden();
        $this->post(route('admin.role.store'), ['name' => 'boss', 'status' => 1, 'permissions' => ['payment.delete']])->assertSessionHasErrors('permissions.0');
    }

    public function test_companies_are_isolated(): void
    {
        $this->seedOwner();
        $this->actingAs($this->owner);
        $fish = Fish::create(['name' => 'Hilsa']);
        $supplier = Supplier::create(['name' => 'Secret Supplier']);

        auth()->logout();
        Tenant::flush();
        app(Provisioner::class)->company(['name' => 'Other Co'], ['name' => 'Other', 'email' => 'other@test.local', 'password' => 'Secret123']);
        $other = User::where('email', 'other@test.local')->firstOrFail();

        $this->actingFresh($other)->get(route('admin.supplier.index'))->assertOk()->assertDontSee('Secret Supplier');
        $this->get(route('admin.supplier.edit', $supplier->id))->assertNotFound();
        $this->get(route('admin.party.statement', ['supplier', $supplier->id]))->assertNotFound();
        $this->post(route('admin.purchase.store'), [
            'supplier_id' => $supplier->id, 'doc_date' => today()->toDateString(), 'status' => 'completed',
            'items' => [['fish_id' => $fish->id, 'weight_kg' => 1, 'rate' => 1]],
        ])->assertSessionHasErrors(['supplier_id', 'items.0.fish_id']);
        // Same names are allowed in different companies.
        $this->post(route('admin.fish.store'), ['name' => 'Hilsa', 'status' => 1])->assertSessionHasNoErrors();
        // Company owners are not platform administrators.
        $this->get(route('admin.platform.index'))->assertForbidden();
        $this->get(route('admin.plan.index'))->assertForbidden();
        $this->get(route('admin.user.edit', $this->owner->id))->assertNotFound();
    }

    public function test_suspended_company_is_blocked_and_disabled_modules_are_hidden(): void
    {
        $this->seedOwner();
        app(Provisioner::class)->company(['name' => 'Other Co'], ['name' => 'Other', 'email' => 'other@test.local', 'password' => 'Secret123']);
        $other = User::where('email', 'other@test.local')->firstOrFail();

        $other->company->update(['modules' => ['sale']]);
        $this->actingFresh($other)->get(route('admin.purchase.index'))->assertNotFound();
        $other->company->update(['subscription_status' => 'suspended']);
        $this->actingFresh($other)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_api_requires_a_token_and_is_tenant_scoped(): void
    {
        $this->seedOwner();
        $this->getJson('/api/v1/fish')->assertUnauthorized();
        $this->actingAs($this->owner);
        Fish::create(['name' => 'Katla']);
        $token = $this->post(route('admin.token.store'), ['name' => 't'])->getSession()->get('token');
        auth()->logout();
        Tenant::flush();

        $this->withToken($token)->getJson('/api/v1/fish')->assertOk()->assertJsonPath('data.0.name', 'Katla');
        $this->withToken($token)->getJson('/api/v1/balances/supplier')->assertOk();
        $this->withToken('wrong')->getJson('/api/v1/fish')->assertUnauthorized();
    }
}

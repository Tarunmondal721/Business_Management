<?php

namespace App\Http\Controllers\Admin;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Support\Field;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends ResourceController
{
    protected string $model = User::class;
    protected string $title = 'Users';
    protected string $singular = 'User';
    protected string $route = 'admin.user';
    protected string $permission = 'user';
    protected array $search = ['name', 'email', 'phone'];
    protected string $imageFolder = 'users';

    protected function query(): Builder
    {
        return User::inCompany()->latest('id');
    }

    protected function fields(?Model $record): array
    {
        // Nobody can hand out a role that is stronger than their own.
        $roles = Role::with('permissions')->where('status', 1)->get()
            ->filter(fn ($role) => auth()->user()->isOwner()
                || ($role->name !== 'admin' && $role->permissions->every(fn ($p) => auth()->user()->can($p->name))))
            ->pluck('name')->values();

        return [
            Field::make('profile_image', 'Photo', 'image')->rules('nullable|image|mimes:jpg,jpeg,png|max:2048')->col('col-12'),
            Field::make('name', 'Name')->rules('required|string|max:255')->listed(),
            // Email is the login, so it is unique across the whole platform.
            Field::make('email', 'Email', 'email')->rules(['required', 'email', Rule::unique('users', 'email')->ignore($record?->id)])->listed(),
            Field::make('phone', 'Phone')->rules('required|string|max:15')->listed(),
            Field::make('role_name', 'Role', 'select')->rules(['required', Rule::in($roles->all())])
                ->options($roles->mapWithKeys(fn ($n) => [$n => ucwords($n)])->all())->listed(fn ($r) => ucwords((string) $r->role_name)),
            Field::make('branch_id', 'Branch', 'select')->rules(['nullable', $this->ownedExists('branches')])
                ->options(fn () => ['' => 'All branches'] + Branch::pluck('name', 'id')->all()),
            Field::make('password', 'Password', 'password')->rules([$record ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()])
                ->help($record ? 'Leave blank to keep the current password.' : 'At least 8 characters with letters and numbers.'),
            Field::make('password_confirmation', 'Confirm password', 'password')->rules('nullable'),
            $this->statusField(),
        ];
    }

    protected function persist(Model $record, array $data, Request $request): void
    {
        unset($data['password_confirmation']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($record->exists) {
            $this->guardOwner($record);
            if ($record->id === auth()->id() && (! $data['status'] || $data['role_name'] !== $record->role_name)) {
                throw ValidationException::withMessages(['role_name' => 'You cannot change your own role or deactivate yourself.']);
            }
        } else {
            $limit = Tenant::company()?->plan?->max_users;
            if ($limit && User::inCompany()->count() >= $limit) {
                throw ValidationException::withMessages(['name' => 'Your plan does not allow more users.']);
            }
            $data['company_id'] = Tenant::id();
        }

        $role = Role::where('name', $data['role_name'])->firstOrFail();
        $data['role_id'] = $role->id;
        $record->fill($data)->save();
        $record->syncRoles($role);
    }

    protected function blocker(Model $record): ?string
    {
        $this->guardOwner($record);
        if ($record->id === auth()->id()) {
            return 'You cannot delete your own account.';
        }

        return $record->is_super_admin || $record->hasRole('admin') ? 'Owner accounts cannot be deleted. Change the role first.' : null;
    }

    /** Only an owner may modify an owner, and nobody may modify someone with more access. */
    private function guardOwner(Model $record): void
    {
        $actor = auth()->user();
        if ($actor->isOwner() || $actor->is($record)) {
            return;
        }
        abort_if($record->isOwner() || $record->getAllPermissions()->contains(fn ($p) => ! $actor->can($p->name)), 403);
    }

    public function edit(string $id)
    {
        $this->guardOwner($this->find($id));

        return parent::edit($id);
    }
}

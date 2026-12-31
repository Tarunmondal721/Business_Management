<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\Modules;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.role.index', ['roles' => Role::withCount('permissions', 'users')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.role.form', ['role' => null, 'granted' => []]);
    }

    public function edit(string $id)
    {
        $role = $this->editable($id);

        return view('admin.role.form', ['role' => $role, 'granted' => $role->permissions->pluck('name')->all()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web', 'company_id' => Tenant::id(), 'status' => $data['status']]);
        $role->syncPermissions($data['permissions']);

        return redirect()->route('admin.role.index')->with('success', 'Role created.');
    }

    public function update(Request $request, string $id)
    {
        $role = $this->editable($id);
        $data = $this->validated($request, $role);
        $old = $role->name;
        $role->update(['name' => $data['name'], 'status' => $data['status']]);
        $role->syncPermissions($data['permissions']);
        User::inCompany()->where('role_name', $old)->update(['role_name' => $role->name]);

        return redirect()->route('admin.role.index')->with('success', 'Role updated.');
    }

    public function destroy(string $id)
    {
        $role = $this->editable($id);
        if ($role->users()->exists()) {
            return back()->with('error', 'Move its users to another role first.');
        }
        $role->delete();

        return back()->with('success', 'Role deleted.');
    }

    /** The owner role is fixed, and nobody may edit a role that outranks them. */
    private function editable(string $id): Role
    {
        $role = Role::findOrFail($id);
        abort_if($role->name === 'admin', 403, 'The owner role cannot be changed.');
        abort_if($role->permissions->contains(fn ($p) => ! auth()->user()->can($p->name)), 403, 'This role has permissions you do not hold.');

        return $role;
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $request->merge(['name' => strtolower(trim((string) $request->input('name')))]);
        // Nobody can grant a permission they do not hold themselves.
        $grantable = array_filter(Modules::allPermissions(), fn ($p) => auth()->user()->can($p));

        return $request->validate([
            'name' => ['required', 'string', 'max:100', 'not_in:admin', Rule::unique('roles', 'name')->where('company_id', Tenant::id())->ignore($role?->id)],
            'status' => 'required|boolean',
            'permissions' => 'required|array',
            'permissions.*' => [Rule::in($grantable)],
        ]);
    }
}

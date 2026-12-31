<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Plan;
use App\Services\Provisioner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** SaaS administration: tenants and their subscriptions. Platform administrators only. */
class PlatformController extends Controller
{
    public function index()
    {
        return view('admin.platform.index', ['companies' => Company::with('plan')->withCount('users')->orderBy('id')->paginate(20)]);
    }

    public function create()
    {
        return view('admin.platform.form', ['company' => null, 'plans' => Plan::pluck('name', 'id')]);
    }

    public function edit(Company $company)
    {
        return view('admin.platform.form', ['company' => $company, 'plans' => Plan::pluck('name', 'id')]);
    }

    public function store(Request $request, Provisioner $provisioner)
    {
        $data = $this->validated($request) + $request->validate([
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|unique:users,email',
            'owner_password' => ['required', Password::min(8)->letters()->numbers()],
        ]);
        $provisioner->company(
            collect($data)->except(['owner_name', 'owner_email', 'owner_password'])->all(),
            ['name' => $data['owner_name'], 'email' => $data['owner_email'], 'password' => $data['owner_password']],
        );

        return redirect()->route('admin.platform.index')->with('success', 'Company created.');
    }

    public function update(Request $request, Company $company)
    {
        $data = $this->validated($request);
        if ($company->id === auth()->user()->company_id && $data['subscription_status'] === 'suspended') {
            return back()->with('error', 'You cannot suspend your own company.');
        }
        $company->update($data);

        return redirect()->route('admin.platform.index')->with('success', 'Company updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'plan_id' => 'nullable|exists:plans,id',
            'subscription_status' => 'required|in:trial,active,suspended',
            'subscription_ends_at' => 'nullable|date',
        ]);
    }
}

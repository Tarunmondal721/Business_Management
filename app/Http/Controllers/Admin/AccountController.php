<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Modules;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** The signed-in user's profile, company settings and the audit trail. */
class AccountController extends Controller
{
    public function profile()
    {
        return view('admin.account.profile', ['tokens' => ApiToken::where('user_id', auth()->id())->latest()->get()]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:15',
            'current_password' => 'required_with:password|nullable|current_password',
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        unset($data['current_password']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $request->user()->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function createToken(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $plain = Str::random(48);
        ApiToken::create(['user_id' => auth()->id(), 'name' => $data['name'], 'token_hash' => hash('sha256', $plain)]);

        return back()->with('token', $plain);
    }

    public function deleteToken(string $id)
    {
        ApiToken::where('user_id', auth()->id())->findOrFail($id)->delete();

        return back()->with('success', 'API token revoked.');
    }

    public function settings()
    {
        return view('admin.account.settings', ['company' => Tenant::company()]);
    }

    public function updateSettings(Request $request)
    {
        $company = Tenant::company();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'tax_number' => 'nullable|string|max:50',
            'currency_symbol' => 'required|string|max:8',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:1024',
            'settlement_alert_days' => 'required|integer|min:1|max:90',
            'expense_categories' => 'nullable|string|max:1000',
            'invoice_footer' => 'nullable|string|max:500',
            'modules' => 'nullable|array',
            'modules.*' => 'in:'.implode(',', array_keys(Modules::TOGGLEABLE)),
        ]);

        if ($request->hasFile('logo')) {
            $data['logo'] = basename($request->file('logo')->store('company', 'public'));
        }
        $settings = ['settlement_alert_days', 'expense_categories', 'invoice_footer'];
        $data['settings'] = [...(array) $company->settings, ...collect($data)->only($settings)->all()];
        $data['modules'] = array_values($data['modules'] ?? []);
        $company->update(collect($data)->except($settings)->all());

        return back()->with('success', 'Settings saved.');
    }

    public function audit(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->query('type'), fn ($q, $v) => $q->where('auditable_type', $v))
            ->when($request->query('user'), fn ($q, $v) => $q->where('user_id', $v))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.account.audit', [
            'logs' => $logs,
            'types' => AuditLog::distinct()->orderBy('auditable_type')->pluck('auditable_type'),
            'users' => User::inCompany()->pluck('name', 'id'),
        ]);
    }
}

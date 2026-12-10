<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Indicator;
use App\Models\Role;
use App\Models\Stakeholder;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->get('tab', 'users');

        $users = User::with(['role', 'stakeholder'])->orderBy('id')->get();
        $roles = Role::withCount('users')->get();
        $stakeholders = Stakeholder::orderBy('name')->get();
        $indicators = Indicator::orderBy('module_group')->orderBy('code')->get();
        $settings = SystemSetting::orderBy('group')->orderBy('key')->get();
        $auditLogs = AuditLog::with('user')->latest('created_at')->paginate(20)->withQueryString();

        return view('admin.index', compact('tab', 'users', 'roles', 'stakeholders', 'indicators', 'settings', 'auditLogs'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:60', 'unique:users,username'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['required', 'exists:roles,id'],
            'stakeholder_id' => ['nullable', 'exists:stakeholders,id'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $user = User::create([
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'stakeholder_id' => $data['stakeholder_id'] ?? null,
            'password' => Hash::make($data['password'] ?: '1234567890'),
            'status' => 'active',
        ]);

        AuditLog::record('admin.user_created', 'User', $user->id, ['username' => $user->username]);

        return redirect()->route('admin.index', ['tab' => 'users'])->with('success', "Pengguna {$user->username} berhasil dibuat.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'stakeholder_id' => ['nullable', 'exists:stakeholders,id'],
            'status' => ['required', 'in:active,inactive'],
            'reset_password' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'role_id' => $data['role_id'],
            'stakeholder_id' => $data['stakeholder_id'] ?? null,
            'status' => $data['status'],
        ];

        if ($request->boolean('reset_password')) {
            $payload['password'] = Hash::make('1234567890');
        }

        $user->update($payload);
        AuditLog::record('admin.user_updated', 'User', $user->id, ['status' => $data['status']]);

        return redirect()->route('admin.index', ['tab' => 'users'])->with('success', "Akun {$user->username} berhasil diperbarui.");
    }

    public function storeIndicator(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:indicators,code'],
            'name' => ['required', 'string', 'max:255'],
            'module_group' => ['required', 'in:KPI,TBL,CHSE,GOVERNANCE'],
            'dimension' => ['required', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:40'],
            'target' => ['required', 'numeric', 'min:0'],
            'weight' => ['required', 'numeric', 'min:0', 'max:10'],
        ]);

        $data['active'] = true;
        $indicator = Indicator::create($data);
        AuditLog::record('admin.indicator_created', 'Indicator', $indicator->id, ['code' => $indicator->code]);

        return redirect()->route('admin.index', ['tab' => 'indicators'])->with('success', 'Indikator evaluasi berhasil ditambahkan.');
    }

    public function updateIndicator(Request $request, Indicator $indicator): RedirectResponse
    {
        $data = $request->validate([
            'target' => ['required', 'numeric', 'min:0'],
            'weight' => ['required', 'numeric', 'min:0', 'max:10'],
            'active' => ['required', 'boolean'],
        ]);

        $indicator->update($data);
        AuditLog::record('admin.indicator_updated', 'Indicator', $indicator->id, $data);

        return redirect()->route('admin.index', ['tab' => 'indicators'])->with('success', "Indikator {$indicator->code} diperbarui.");
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'readiness_threshold_continue' => ['required', 'numeric', 'min:1', 'max:100'],
            'readiness_threshold_fix' => ['required', 'numeric', 'min:1', 'max:100'],
            'risk_threshold_high' => ['required', 'integer', 'min:1', 'max:25'],
            'risk_threshold_medium' => ['required', 'integer', 'min:1', 'max:25'],
            'dss_weights' => ['required', 'array'],
            'dss_weights.*' => ['required', 'numeric', 'min:0', 'max:1'],
            'destination_name' => ['required', 'string', 'max:255'],
        ]);

        foreach (['readiness_threshold_continue', 'readiness_threshold_fix', 'risk_threshold_high', 'risk_threshold_medium', 'destination_name'] as $key) {
            SystemSetting::where('key', $key)->update(['value' => (string) $data[$key]]);
        }

        SystemSetting::where('key', 'dss_weights')->update([
            'value' => json_encode($data['dss_weights']),
        ]);

        AuditLog::record('admin.settings_updated', 'SystemSetting', null, ['keys' => array_keys($data)]);

        return redirect()->route('admin.index', ['tab' => 'settings'])->with('success', 'Parameter evaluasi dan pengaturan sistem berhasil disimpan.');
    }
}

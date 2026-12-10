<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['role', 'stakeholder']);
        $recentActivities = AuditLog::where('user_id', $user->id)
            ->latest('created_at')
            ->take(10)
            ->get();

        return view('profile.index', compact('user', 'recentActivities'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        AuditLog::record('auth.password_changed', 'User', $user->id);

        return back()->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }
}

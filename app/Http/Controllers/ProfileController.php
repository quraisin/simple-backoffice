<?php

namespace App\Http\Controllers;

use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit');
    }

    public function updatePassword(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->update(['password' => $data['password']]);
        $audit->record($user, 'admin.own_password_changed');
        $request->session()->regenerate();

        return back()->with('status', 'Password Anda berhasil diperbarui.');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'different:current_password', Password::min(8), 'confirmed'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $user = $request->user();
            $user->forceFill(['password' => Hash::make($validated['password']), 'password_changed_at' => $user->role === 'admin' && hash_equals(config('admin.password'), $validated['password']) ? null : now()])->save();
            Auth::logoutOtherDevices($validated['password']);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }
            AuditLog::record($user, $user, 'password changed', null, ['field' => 'password']);
        });
        $request->session()->regenerate();

        return back()->with('status', 'password-updated');
    }
}

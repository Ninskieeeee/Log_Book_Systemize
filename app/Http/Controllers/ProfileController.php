<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CalendarAdjustment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = $request->user();
            $fields = ['name', 'email', 'required_hours'];
            $before = $user->only($fields);
            $user->fill($request->safe()->only($fields));
            if ($user->isDirty('email')) {
                DB::table('password_reset_tokens')->whereIn('email', [$before['email'], $user->email])->delete();
                $user->email_verified_at = null;
            }
            if ($user->isDirty($fields)) {
                $changed = array_keys($user->getDirty());
                $user->save();
                AuditLog::record($user, $user, 'profile updated', array_intersect_key($before, array_flip($changed)), $user->only(array_intersect($fields, $changed)));
            }
        });

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if (CalendarAdjustment::where('created_by', $user->id)->exists()) {
            return back()->withErrors(['password' => 'Accounts that created calendar entries cannot be deleted.'], 'userDeletion');
        }

        if (AttendanceRecord::where('user_id', $user->id)->exists()) {
            return back()->withErrors(['password' => 'Accounts with attendance history cannot be deleted.'], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

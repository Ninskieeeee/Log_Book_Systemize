<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManageAccountRequest;
use App\Http\Requests\UserSearchRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function users(UserSearchRequest $request): View
    {
        $search = $request->boolean('filtered') ? session('filters.admin.users') : $request->validated('search');
        $people = User::where('role', 'user')->when(filled($search), fn ($q) => $q->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
        )->orderBy('name')->orderBy('id')->paginate(20)->appends($request->only('filtered'));

        return view('admin.users', compact('people', 'search'));
    }

    public function update(ManageAccountRequest $request, User $person): RedirectResponse
    {
        $action = $request->validated('action');
        DB::transaction(function () use ($request, $person, $action) {
            $account = User::whereKey($person)->where('role', 'user')->lockForUpdate()->firstOrFail();
            $before = $account->only('name', 'email', 'is_active');
            if ($action === 'email') {
                $account->email = $request->validated('email');
                if (! $account->isDirty('email')) {
                    return;
                }
                $account->email_verified_at = null;
            } elseif ($action === 'reset') {
                $account->password_changed_at = now();
                $account->password = Hash::make($request->validated('password'));
            } else {
                $account->is_active = $action === 'activate';
                if (! $account->isDirty('is_active')) {
                    return;
                }
            }
            if ($action !== 'activate') {
                $account->setRememberToken(Str::random(60));
                DB::table('password_reset_tokens')->whereIn('email', [$before['email'], $account->email])->delete();
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table'))->where('user_id', $account->id)->delete();
                }
            }
            $account->save();
            AuditLog::record($request->user(), $account, match ($action) {
                'email' => 'email changed','reset' => 'password reset','activate' => 'reactivated','deactivate' => 'deactivated',
            }, $before, $account->only('name', 'email', 'is_active'));
        });

        return back()->with('notice', match ($action) {
            'email' => 'Email updated for ', 'reset' => 'Password reset for ', default => 'Account status updated for '
        }.$person->name.'.');
    }

    public function audit(): View
    {
        $logs = AuditLog::with('actor:id,name,email')->orderByDesc('id')->paginate(25);

        return view('admin.audit', compact('logs'));
    }
}

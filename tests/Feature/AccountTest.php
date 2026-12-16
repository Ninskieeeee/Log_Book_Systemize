<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_roles_and_admin_access(): void
    {
        $this->seed();
        $this->seed();
        $account = User::sole();
        $this->assertSame('admin', $account->role);
        $this->assertSame('Administrator', $account->name);
        $this->assertSame(config('admin.email'), $account->email);
        $this->assertTrue($account->is_active);
        $this->assertNotNull($account->email_verified_at);
        $this->assertTrue(Hash::check(config('admin.password'), $account->password));
        foreach (['attendance_records', 'audit_logs', 'settings'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseCount('calendar_adjustments', 40);
        $this->get('/logbook/admin')->assertRedirect('/logbook/login');
        $this->post('/logbook/login', ['email' => $account->email, 'password' => config('admin.password')])->assertSessionHasNoErrors();
        $this->get('/logbook/admin')->assertOk()->assertSee('You are using the default password.');
        $this->get('/logbook/admin')->assertSee('You are using the default password.');
        $this->post('/logbook/logout');
        $this->flushSession()->actingAs(User::factory()->create()->refresh())->get('/logbook/admin')->assertForbidden();
    }

    public function test_changed_admin_credentials_survive_reseeding(): void
    {
        $this->seed();
        $account = User::sole();
        $email = fake()->safeEmail();
        $password = Str::password(20);
        $this->flushSession()->actingAs($account)->patch('/logbook/account-settings', [
            'name' => 'Updated name', 'email' => $email, 'current_password' => config('admin.password'),
        ])->assertSessionHasNoErrors();
        $this->put('/logbook/password', [
            'current_password' => config('admin.password'), 'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasNoErrors();
        $this->post('/logbook/logout');
        $this->seed();
        $this->assertSame($email, User::sole()->email);
        $this->assertSame('Updated name', User::sole()->name);
        $this->assertNotNull(User::sole()->password_changed_at);
        $this->post('/logbook/login', compact('email', 'password'))->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($account);
        $this->get('/logbook/dashboard')->assertOk()->assertDontSee('You are using the default password.');
        $this->assertDatabaseCount('audit_logs', 2);
        $history = AuditLog::all()->toJson();
        $this->assertStringNotContainsString($password, $history);
        $this->assertStringNotContainsString(config('admin.password'), $history);
    }

    public function test_email_changes_require_password_unique_address_and_proper_role(): void
    {
        $user = User::factory()->create()->refresh();
        $other = User::factory()->create()->refresh();
        $new = fake()->safeEmail();
        $this->flushSession()->actingAs($user);
        foreach ([null, 'incorrect'] as $wrong) {
            $this->patch('/logbook/account-settings', ['name' => $user->name, 'email' => $new, 'current_password' => $wrong])->assertSessionHasErrors('current_password');
        }
        $this->patch('/logbook/account-settings', ['name' => $user->name, 'email' => $other->email, 'current_password' => config('testing.password')])->assertSessionHasErrors('email');
        $url = route('admin.users.update', $other);
        $this->patch($url, ['action' => 'email', 'email' => $new])->assertForbidden();
        $this->patch($url, ['action' => 'reset'])->assertForbidden();
        $this->assertSame($other->email, $other->fresh()->email);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->flushSession()->actingAs($admin)->patch($url, ['action' => 'email', 'email' => $new])->assertSessionHasNoErrors();
        $this->assertSame($new, $other->fresh()->email);
        $this->assertNull($other->fresh()->email_verified_at);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'email changed']);
    }

    public function test_inactive_account_cannot_log_in_or_keep_a_session(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->post('/logbook/login', ['email' => $user->email, 'password' => config('testing.password')])->assertSessionHasErrors('email');
        $this->flushSession()->actingAs($user)->get('/logbook/dashboard')->assertRedirect('/logbook/login');
        $this->assertGuest();
    }

    public function test_hours_must_be_positive_whole_numbers(): void
    {
        foreach ([null, 0, -1, 2.5] as $hours) {
            $this->post('/logbook/signup', ['required_hours' => $hours])->assertSessionHasErrors('required_hours');
        }
    }
}

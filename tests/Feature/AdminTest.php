<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Tests\WithWorkPeriod;

class AdminTest extends TestCase
{
    use RefreshDatabase;
    use WithWorkPeriod;

    private User $admin;

    private User $person;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->person = User::factory()->create(['name' => 'Maya Santos', 'email' => 'maya@example.test'])->refresh();
    }

    public function test_users_cannot_manage_accounts_or_read_history_and_admin_cannot_target_admin(): void
    {
        $this->flushSession()->actingAs($this->person)->get('/logbook/admin/users')->assertForbidden();
        $this->get('/logbook/admin/audit-log')->assertForbidden();
        $this->patch(route('admin.users.update', $this->person), ['action' => 'deactivate'])->assertForbidden();
        $this->flushSession()->actingAs($this->admin)->patch(route('admin.users.update', $this->admin), ['action' => 'deactivate'])->assertForbidden();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_search_status_changes_and_attendance_history(): void
    {
        $other = User::factory()->create();
        $this->flushSession()->actingAs($this->person)->put(route('attendance.write', [$this->person, '2026-12-10']), ['am_in' => '08:00', 'am_out' => '11:00']);
        $this->flushSession()->actingAs($this->admin)->post(route('admin.users.filter'), ['search' => $this->person->email])->assertRedirect('/logbook/admin/users?filtered=1');
        $this->get('/logbook/admin/users?filtered=1')->assertOk()->assertSee('Maya Santos')->assertSee('User 1')->assertDontSee($other->email);
        $url = route('admin.users.update', $this->person);
        $this->patch($url, ['action' => 'deactivate'])->assertRedirect();
        $this->assertFalse($this->person->fresh()->is_active);
        $this->patch($url, ['action' => 'activate'])->assertRedirect();
        $this->assertTrue($this->person->fresh()->is_active);
        $this->assertSame($this->person->user_number, $this->person->fresh()->user_number);
        $this->assertDatabaseCount('attendance_records', 1);
        $this->get('/logbook/admin/audit-log')->assertOk()->assertSee('Deactivated')->assertSee('Reactivated')->assertSee('2026-12-10')->assertSee('08:00');
    }

    public function test_reset_requires_confirmation_revokes_tokens_and_keeps_secrets_out_of_history(): void
    {
        $url = route('admin.users.update', $this->person);
        $payload = ['action' => 'reset', 'password' => config('testing.replacement')];
        $this->flushSession()->actingAs($this->admin)->patch($url, $payload)->assertSessionHasErrors('password');
        DB::table('password_reset_tokens')->insert(['email' => $this->person->email, 'token' => 'stale']);
        $this->patch($url, $payload + ['password_confirmation' => $payload['password']])->assertSessionHasNoErrors();
        $updated = $this->person->fresh();
        $this->assertTrue(Hash::check($payload['password'], $updated->password));
        $this->assertNotSame($this->person->remember_token, $updated->remember_token);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $audit = AuditLog::sole();
        $this->assertSame($this->admin->id, $audit->actor_id);
        $this->assertSame('password reset', $audit->action);
        $this->assertArrayNotHasKey('password', $audit->new_values);
        $this->get('/logbook/admin/audit-log')->assertOk()->assertDontSee($payload['password'])->assertDontSee($updated->password);
    }
}

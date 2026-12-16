<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_titles_and_redirects(): void
    {
        $this->get('/')->assertRedirect('/logbook/login');
        $this->get('/login')->assertStatus(301)->assertRedirect('/logbook/login');
        $this->get('/register')->assertStatus(301)->assertRedirect('/logbook/signup');
        foreach (['login' => 'Log In', 'signup' => 'Sign Up', 'forgot-password' => 'Forgot Password', 'reset-password/example' => 'Reset Password'] as $page => $name) {
            $this->get('/logbook/'.$page)->assertOk()->assertSee("<title>Logbook {$name} | Digital Logbook</title>", false);
        }
        $this->get('/missing')->assertNotFound()->assertSee('Logbook - Page Not Found | Digital Logbook');
    }

    public function test_signed_in_titles_follow_role_and_logout(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/')->assertRedirect('/logbook/dashboard');
        foreach (['dashboard' => 'Dashboard - User 1', 'records' => '- Records', 'account-settings' => '- Account Settings', 'my-hours' => '- My Hours'] as $page => $name) {
            $this->get('/logbook/'.$page)->assertOk()->assertSee("<title>Logbook {$name} | Digital Logbook</title>", false);
        }
        $this->get('/logbook/admin/users')->assertForbidden()->assertSee('Logbook - Access Denied | Digital Logbook');
        $this->post(route('logout'));
        $this->followingRedirects()->get('/')->assertSee('Logbook Log In | Digital Logbook');
    }

    public function test_admin_titles_and_private_search(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/logbook/dashboard')->assertSee('Logbook Dashboard - Admin | Digital Logbook');
        foreach (['users' => 'Users', 'calendar-adjustments' => 'Calendar Adjustments', 'work-period' => 'Work Period', 'audit-log' => 'Audit Log'] as $page => $name) {
            $this->get('/logbook/admin/'.$page)->assertOk()->assertSee("<title>Logbook Admin - {$name} | Digital Logbook</title>", false);
        }
        $user = User::factory()->create();
        $this->post(route('admin.users.filter'), ['search' => $user->email])->assertRedirect('/logbook/admin/users?filtered=1');
        $this->get('/logbook/admin/users?filtered=1')->assertSee($user->name);
    }
}

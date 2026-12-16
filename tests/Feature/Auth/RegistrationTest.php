<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/logbook/signup');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/logbook/signup', [
            'required_hours' => 360,
            'role' => 'admin',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => config('testing.password'),
            'password_confirmation' => config('testing.password'),
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'user', 'required_hours' => 360]);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_numbers_survive_deactivation_and_deletion(): void
    {
        $this->seed();
        $admin = User::sole();
        $this->assertNull($admin->user_number);
        foreach ([1, 2, 3] as $number) {
            $password = Str::password();
            $this->post(route('register'), ['name' => 'Test Account', 'email' => fake()->unique()->safeEmail(), 'password' => $password, 'password_confirmation' => $password, 'required_hours' => 480, 'user_number' => 500])->assertSessionHasNoErrors();
            $user = auth()->user();
            $this->assertSame($number, (int) $user->user_number);
            $this->get(route('dashboard'))->assertSee('User '.$number);
            $this->post(route('logout'));
            if ($number === 1) {
                $user->forceFill(['is_active' => false])->save();
            }
            if ($number === 2) {
                $user->delete();
            }
        }
        $this->actingAs($admin)->get(route('admin.users'))->assertSee('User 1')->assertSee('User 3');
    }
}

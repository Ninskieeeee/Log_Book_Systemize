<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/logbook/account-settings')
            ->put('/logbook/password', [
                'current_password' => config('testing.password'),
                'password' => config('testing.replacement'),
                'password_confirmation' => config('testing.replacement'),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/logbook/account-settings');

        $this->assertTrue(Hash::check(config('testing.replacement'), $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/logbook/account-settings')
            ->put('/logbook/password', [
                'current_password' => 'wrong-password',
                'password' => config('testing.replacement'),
                'password_confirmation' => config('testing.replacement'),
            ]);

        $response
            ->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/logbook/account-settings');
    }
}

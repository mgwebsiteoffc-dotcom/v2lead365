<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_home(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_login_accepts_formatted_indian_mobile_numbers(): void
    {
        $response = $this->post(route('auth.send-otp'), [
            'phone' => '+91 98765 43210',
        ]);

        $response
            ->assertRedirect('/verify-otp?phone=9876543210')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'phone' => '9876543210',
        ]);
    }

    public function test_user_can_verify_otp_and_continue_to_onboarding(): void
    {
        $user = User::factory()->create([
            'phone' => '9876543210',
            'role' => 'admin',
            'is_active' => true,
            'otp' => bcrypt('123456'),
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->post(route('auth.verify-otp'), [
            'phone' => '98765 43210',
            'otp' => '123 456',
        ]);

        $response->assertRedirect('/onboarding');
        $this->assertAuthenticatedAs($user);
    }
}

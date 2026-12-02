<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_a_job_seeker_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '0123456789',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'job_seeker')
            ->assertJsonPath('data.user.email', 'test@example.com');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role' => 'job_seeker',
            'status' => 'active',
        ]);
    }

    public function test_user_can_login_and_is_rejected_when_inactive(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJsonPath('data.role', 'job_seeker');

        $user->update(['status' => 'inactive']);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_authenticated_job_seeker_can_clear_profile_fields(): void
    {
        $user = User::factory()->create([
            'phone' => '0123456789',
        ]);
        $user->jobSeekerProfile()->create([
            'address' => 'Old address',
        ]);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/profile', [
                'phone' => null,
                'address' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.user.phone', null)
            ->assertJsonPath('data.user.job_seeker_profile.address', null);
    }
}

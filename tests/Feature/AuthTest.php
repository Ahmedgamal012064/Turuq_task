<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('mongodb')) {
            $this->markTestSkipped('MongoDB PHP extension is not installed.');
        }

        User::query()->delete();
        UserProfile::query()->delete();
    }

    public function test_user_can_register_and_receive_token(): void
    {
        $response = $this->postJson('/auth/register', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['success', 'token']);
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $this->postJson('/auth/register', [
            'email' => 'dup@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/auth/register', [
            'email' => 'dup@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $this->postJson('/auth/register', [
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/auth/login', [
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'token']);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson('/auth/login', [
            'email' => 'wrong@example.com',
            'password' => 'wrongpass',
        ]);

        $response->assertStatus(401);
    }
}

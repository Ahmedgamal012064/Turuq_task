<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use Tests\TestCase;

class UserProfileTest extends TestCase
{
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('mongodb')) {
            $this->markTestSkipped('MongoDB PHP extension is not installed.');
        }

        User::query()->delete();
        UserProfile::query()->delete();

        $response = $this->postJson('/auth/register', [
            'email' => 'profile_test@example.com',
            'password' => 'password123',
        ]);

        $this->token = $response->json('token');
    }

    private function authHeaders(): array
    {
        return ['Authorization' => 'Bearer '.$this->token];
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $response = $this->getJson('/users');

        $response->assertStatus(401);
    }

    public function test_can_create_user_profile(): void
    {
        $response = $this->postJson('/users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'age' => 30,
        ], $this->authHeaders());

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'John Doe')
            ->assertJsonPath('data.email', 'john@example.com');
    }

    public function test_create_requires_name_and_email(): void
    {
        $response = $this->postJson('/users', [
            'age' => 25,
        ], $this->authHeaders());

        $response->assertStatus(422);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->postJson('/users', [
            'name' => 'User One',
            'email' => 'unique@example.com',
        ], $this->authHeaders());

        $response = $this->postJson('/users', [
            'name' => 'User Two',
            'email' => 'unique@example.com',
        ], $this->authHeaders());

        $response->assertStatus(409);
    }

    public function test_can_list_users_with_pagination(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/users', [
                'name' => "User {$i}",
                'email' => "user{$i}@example.com",
                'age' => 20 + $i,
            ], $this->authHeaders());
        }

        $response = $this->getJson('/users?page=1&limit=2', $this->authHeaders());

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('pagination.total', 3);
    }

    public function test_can_filter_users_by_age(): void
    {
        $this->postJson('/users', [
            'name' => 'Young',
            'email' => 'young@example.com',
            'age' => 25,
        ], $this->authHeaders());

        $this->postJson('/users', [
            'name' => 'Old',
            'email' => 'old@example.com',
            'age' => 40,
        ], $this->authHeaders());

        $response = $this->getJson('/users?age=25', $this->authHeaders());

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.age', 25);
    }

    public function test_can_get_user_by_id(): void
    {
        $createResponse = $this->postJson('/users', [
            'name' => 'Jane',
            'email' => 'jane@example.com',
        ], $this->authHeaders());

        $userId = $createResponse->json('data._id');

        $response = $this->getJson("/users/{$userId}", $this->authHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Jane');
    }

    public function test_returns_404_for_missing_user(): void
    {
        $response = $this->getJson('/users/507f1f77bcf86cd799439011', $this->authHeaders());

        $response->assertStatus(404);
    }

    public function test_can_update_user_profile(): void
    {
        $createResponse = $this->postJson('/users', [
            'name' => 'Original',
            'email' => 'update@example.com',
            'age' => 30,
        ], $this->authHeaders());

        $userId = $createResponse->json('data._id');

        $response = $this->putJson("/users/{$userId}", [
            'name' => 'Updated',
            'age' => 31,
        ], $this->authHeaders());

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated')
            ->assertJsonPath('data.age', 31);
    }

    public function test_can_delete_user_profile(): void
    {
        $createResponse = $this->postJson('/users', [
            'name' => 'ToDelete',
            'email' => 'delete@example.com',
        ], $this->authHeaders());

        $userId = $createResponse->json('data._id');

        $deleteResponse = $this->deleteJson("/users/{$userId}", [], $this->authHeaders());
        $deleteResponse->assertStatus(200);

        $getResponse = $this->getJson("/users/{$userId}", $this->authHeaders());
        $getResponse->assertStatus(404);
    }
}

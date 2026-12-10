<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'TestPassword123!';

    public function test_user_can_register(): void
    {
        $response = $this->postJson(
            '/api/v1/auth/register',
            [
                'name' => 'Test User',
                'email' => 'new@example.com',
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ]
        );

        $response
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.role', 'USER')
            ->assertJsonMissingPath('data.password');

        $user = User::where(
            'email',
            'new@example.com'
        )->firstOrFail();

        $this->assertTrue(
            Hash::check(self::PASSWORD, $user->password)
        );

        $this->assertSame(
            UserRole::USER,
            $user->role
        );
    }

    public function test_registration_requires_valid_fields(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors([
                'name',
                'email',
                'password',
            ]);
    }

    public function test_user_cannot_register_as_admin(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Unauthorized Admin',
            'email' => 'unauthorized@example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'role' => 'ADMIN',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        $this->assertDatabaseMissing('users', [
            'email' => 'unauthorized@example.com',
        ]);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Duplicate User',
            'email' => 'existing@example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_password_over_bcrypt_limit_is_rejected(): void
    {
        $password = str_repeat('a', 73);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Test User',
            'email' => 'longpassword@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'password' => self::PASSWORD,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.role', 'USER')
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_invalid_credentials_return_generic_error(): void
    {
        $user = User::factory()->create([
            'password' => self::PASSWORD,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'WrongPassword123!',
        ])
            ->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Invalid email or password.'
            );

        $this->postJson('/api/v1/auth/login', [
            'email' => 'unknown@example.com',
            'password' => self::PASSWORD,
        ])
            ->assertUnauthorized()
            ->assertJsonPath(
                'message',
                'Invalid email or password.'
            );

        $this->assertGuest('web');
    }

    public function test_unauthenticated_user_cannot_access_me(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_authenticated_user_can_access_me(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_admin_can_view_assignable_users(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::ADMIN,
        ]);

        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $this->actingAs($admin, 'web')
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath(
                'data.items.0.id',
                $user->id
            )
            ->assertJsonPath(
                'data.items.0.role',
                'USER'
            )
            ->assertJsonMissingPath(
                'data.items.0.password'
            );
    }

    public function test_regular_user_cannot_access_admin_endpoint(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::USER,
        ]);

        $this->actingAs($user, 'web')
            ->getJson('/api/v1/users')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertGuest('web');
    }

    public function test_login_is_rate_limited(): void
    {
        $credentials = [
            'email' => 'unknown@example.com',
            'password' => self::PASSWORD,
        ];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(
                '/api/v1/auth/login',
                $credentials
            )->assertUnauthorized();
        }

        $this->postJson(
            '/api/v1/auth/login',
            $credentials
        )
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertHeader('Retry-After');
    }
}
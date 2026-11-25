<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_registration_creates_a_user_with_a_hashed_password_and_returns_201(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Nour',
            'email' => 'nour@example.com',
            'password' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Nour')
            ->assertJsonPath('data.email', 'nour@example.com')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.token');

        $user = User::query()->where('email', 'nour@example.com')->firstOrFail();

        $this->assertModelExists($user);
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_registration_returns_422_when_email_is_already_used(): void
    {
        User::factory()->create(['email' => 'nour@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Nour',
            'email' => 'nour@example.com',
            'password' => 'secret123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_returns_422_for_invalid_fields(): void
    {
        $this->postJson('/api/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_returns_a_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'name' => 'Nour',
            'email' => 'nour@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'nour@example.com',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', 'nour@example.com')
            ->assertJsonMissingPath('data.user.password');

        $token = $response->json('data.token');
        $plainTextToken = explode('|', $token, 2)[1];

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'token' => hash('sha256', $plainTextToken),
        ]);
    }

    public function test_login_returns_401_for_an_incorrect_password(): void
    {
        User::factory()->create([
            'email' => 'nour@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'nour@example.com',
            'password' => 'incorrect',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Les identifiants sont incorrects.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_returns_401_for_an_unknown_email(): void
    {
        $this->postJson('/api/login', [
            'email' => 'unknown@example.com',
            'password' => 'secret123',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Les identifiants sont incorrects.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_endpoint_returns_401_without_a_token(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_user_endpoint_returns_only_public_user_fields_with_a_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth-api-test')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('auth-api-test')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/logout')
            ->assertNoContent();

        $plainTextToken = explode('|', $token, 2)[1];

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $plainTextToken),
        ]);

        Auth::forgetGuards();

        $this->getJson('/api/user')->assertUnauthorized();
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionAuthControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_valid_credentials_start_a_session_and_redirect_to_subjects(): void
    {
        $user = User::factory()->create([
            'email' => 'student@example.com',
            'password' => 'secret123',
        ]);

        $this->post(route('login.store'), [
            'email' => 'student@example.com',
            'password' => 'secret123',
        ])
            ->assertRedirect(route('subjects.page'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_page_links_to_registration(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Pas encore de compte ? Créer un compte')
            ->assertSee(route('register'));
    }

    public function test_registration_page_renders_form_and_link_to_login(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSeeText('S\'inscrire')
            ->assertSee('password_confirmation')
            ->assertSee(route('register.store'))
            ->assertSeeText('Vous avez déjà un compte ? Se connecter')
            ->assertSee(route('login'));
    }

    public function test_registration_creates_user_hashes_password_logs_in_and_redirects_home(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Étudiante UniDay',
            'email' => 'etudiante@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'etudiante@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Étudiante UniDay',
            'email' => 'etudiante@example.com',
        ]);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_dashboard_redirects_guests_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('welcome')
            ->assertSee('Dashboard')
            ->assertSee(route('dashboard'));
    }

    public function test_registration_rejects_duplicate_email_with_french_validation_error(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Nouvelle étudiante',
                'email' => 'existing@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'email' => 'Cette adresse courriel est déjà utilisée.',
            ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_validates_required_fields_and_password_confirmation_in_french(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [
                'email' => 'new@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'different123',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'name' => 'Le nom est obligatoire.',
                'password' => 'La confirmation du mot de passe ne correspond pas.',
            ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_invalid_email_and_short_password_in_french(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Nouvelle étudiante',
                'email' => 'adresse-invalide',
                'password' => 'court',
                'password_confirmation' => 'court',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'email' => 'L’adresse courriel doit être valide.',
                'password' => 'Le mot de passe doit contenir au moins 8 caractères.',
            ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_credentials_return_to_login_with_an_error(): void
    {
        User::factory()->create([
            'email' => 'student@example.com',
            'password' => 'secret123',
        ]);

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'student@example.com',
                'password' => 'incorrect',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Les identifiants saisis sont incorrects.']);

        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}

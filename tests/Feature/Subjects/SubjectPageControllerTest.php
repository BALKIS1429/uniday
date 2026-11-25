<?php

namespace Tests\Feature\Subjects;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubjectPageControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_guest_is_redirected_to_login_from_the_subjects_page(): void
    {
        $this->get(route('subjects.page'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_the_subjects_interface_and_navigation_link(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('subjects.page'))
            ->assertOk()
            ->assertViewIs('subjects.index')
            ->assertSee('Vos matières')
            ->assertSee('Ajouter une matière')
            ->assertSee(route('subjects.page'))
            ->assertSee(route('logout'));
    }

    public function test_sanctum_session_fetch_returns_only_the_authenticated_users_subjects(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $user->subjects()->create(['name' => 'Mathématiques']);
        $otherUser->subjects()->create(['name' => 'Matière privée']);

        $this->actingAs($user)
            ->withHeader('Origin', 'http://localhost')
            ->getJson('/api/subjects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mathématiques')
            ->assertJsonMissing(['name' => 'Matière privée']);
    }
}

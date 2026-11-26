<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChallengesPageControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('challenges.page'))
            ->assertRedirect(route('login'));
    }

    public function test_empty_user_has_no_completed_challenge(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('challenges.page'))
            ->assertOk()
            ->assertViewHas('completedChallengeCount', 0)
            ->assertSee('Défis')
            ->assertSee('Récompenses');
    }

    public function test_completed_task_unlocks_first_challenge(): void
    {
        $user = User::factory()->create();

        $user->tasks()->create([
            'title' => 'Devoir accompli',
            'due_date' => '2026-12-10',
            'status' => 'completed',
            'priority' => 'medium',
        ]);

        $this->actingAs($user)
            ->get(route('challenges.page'))
            ->assertOk()
            ->assertViewHas('completedChallengeCount', 1)
            ->assertSee('Badge Débutant');
    }
}

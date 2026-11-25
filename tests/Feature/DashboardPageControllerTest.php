<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPageControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_only_owned_dashboard_totals(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $user = User::factory()->create(['name' => 'Nour']);
        $otherUser = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);

        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Révision terminée',
            'due_date' => '2026-11-20',
            'status' => 'completed',
            'priority' => 'medium',
        ]);
        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Exercice à venir',
            'due_date' => '2026-12-10',
            'status' => 'pending',
            'priority' => 'high',
        ]);

        $otherUser->subjects()->create(['name' => 'Matière privée']);
        $otherUser->tasks()->create([
            'title' => 'Devoir privé',
            'due_date' => '2026-12-11',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('welcome')
            ->assertViewHas('subjectCount', 1)
            ->assertViewHas('taskCount', 2)
            ->assertViewHas('completedTaskCount', 1)
            ->assertViewHas('pendingTaskCount', 1)
            ->assertViewHas('completionPercentage', 50)
            ->assertSee('Bonjour, Nour')
            ->assertSee('Révision terminée')
            ->assertSee('Exercice à venir')
            ->assertDontSee('Devoir privé')
            ->assertDontSee('Matière privée');
    }

    public function test_empty_dashboard_shows_zero_progress_and_empty_states(): void
    {
        $this->travelTo('2026-11-25 10:00:00');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('subjectCount', 0)
            ->assertViewHas('taskCount', 0)
            ->assertViewHas('completedTaskCount', 0)
            ->assertViewHas('pendingTaskCount', 0)
            ->assertViewHas('completionPercentage', 0)
            ->assertSee('Aucun devoir à venir')
            ->assertSee('Ajoutez votre premier devoir');
    }
}

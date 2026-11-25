<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SosExamPageControllerTest extends TestCase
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
        $this->get(route('sos.page'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_urgent_owned_tasks(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Chimie']);

        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Réviser les réactions',
            'due_date' => '2026-11-20',
            'priority' => 'high',
            'status' => 'pending',
        ]);
        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Lire le chapitre',
            'due_date' => '2026-12-10',
            'priority' => 'low',
            'status' => 'completed',
        ]);
        $otherUser->tasks()->create([
            'title' => 'Devoir privé urgent',
            'due_date' => '2026-11-21',
            'priority' => 'high',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('sos.page'))
            ->assertOk()
            ->assertViewIs('sos.index')
            ->assertViewHas('highPriorityCount', 1)
            ->assertViewHas('overdueCount', 1)
            ->assertViewHas('subjectCount', 1)
            ->assertSee('Réviser les réactions')
            ->assertDontSee('Devoir privé urgent');
    }

    public function test_user_with_no_pending_tasks_sees_ready_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('sos.page'))
            ->assertOk()
            ->assertViewHas('urgentTasks', fn ($tasks) => $tasks->isEmpty())
            ->assertSee('Vous êtes prêt');
    }
}

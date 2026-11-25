<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProgressPageControllerTest extends TestCase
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
        $this->get(route('progress.page'))
            ->assertRedirect(route('login'));
    }

    public function test_user_sees_global_and_per_subject_progress(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Algèbre']);

        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Terminé',
            'due_date' => '2026-12-10',
            'status' => 'completed',
        ]);
        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'À faire',
            'due_date' => '2026-12-11',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('progress.page'))
            ->assertOk()
            ->assertViewIs('progress.index')
            ->assertViewHas('taskCount', 2)
            ->assertViewHas('completedTaskCount', 1)
            ->assertViewHas('pendingTaskCount', 1)
            ->assertViewHas('globalPercentage', 50)
            ->assertSee('Algèbre')
            ->assertSee('50%');
    }

    public function test_empty_user_sees_zero_progress(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('progress.page'))
            ->assertOk()
            ->assertViewHas('taskCount', 0)
            ->assertViewHas('remainingTaskCount', 0)
            ->assertViewHas('globalPercentage', 0)
            ->assertSee('Ajoutez une matière');
    }

    public function test_tasks_without_subject_are_included_in_progress(): void
    {
        $user = User::factory()->create();
        $user->tasks()->create([
            'title' => 'Sans matière terminée',
            'due_date' => '2026-12-10',
            'status' => 'completed',
        ]);
        $user->tasks()->create([
            'title' => 'Sans matière à faire',
            'due_date' => '2026-12-11',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('progress.page'))
            ->assertOk()
            ->assertViewHas('taskCount', 2)
            ->assertViewHas('completedTaskCount', 1)
            ->assertViewHas('globalPercentage', 50)
            ->assertViewHas('subjectProgress', fn ($progress) => $progress->contains(
                fn ($subject) => $subject->name === 'Sans matière'
                    && $subject->tasks_count === 2
                    && $subject->completed_tasks_count === 1
                    && (float) $subject->percentage === 50.0
            ))
            ->assertSee('Sans matière')
            ->assertSee('1 / 2 terminées');
    }

    public function test_completed_pending_and_in_progress_tasks_are_counted_separately(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Physique']);

        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Terminé',
            'due_date' => '2026-12-10',
            'status' => 'completed',
        ]);
        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'En attente',
            'due_date' => '2026-12-11',
            'status' => 'pending',
        ]);
        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'En cours',
            'due_date' => '2026-12-12',
            'status' => 'in_progress',
        ]);

        $this->actingAs($user)
            ->get(route('progress.page'))
            ->assertOk()
            ->assertViewHas('taskCount', 3)
            ->assertViewHas('completedTaskCount', 1)
            ->assertViewHas('pendingTaskCount', 1)
            ->assertViewHas('inProgressTaskCount', 1)
            ->assertViewHas('remainingTaskCount', 2)
            ->assertViewHas('globalPercentage', 33.33)
            ->assertViewHas('subjectProgress', fn ($progress) => $progress->contains(
                fn ($item) => $item->name === 'Physique'
                    && $item->tasks_count === 3
                    && $item->completed_tasks_count === 1
                    && $item->percentage === 33.33
            ))
            ->assertSee('Terminées')
            ->assertSee('En cours')
            ->assertSee('À faire')
            ->assertSee('33.33%');
    }

    public function test_academic_progress_displays_laravel_android_and_three_exact_statuses(): void
    {
        $user = User::factory()->create();
        $laravel = $user->subjects()->create(['name' => 'Laravel']);
        $android = $user->subjects()->create(['name' => 'Android']);

        $user->tasks()->create([
            'subject_id' => $laravel->id,
            'title' => 'Réviser Laravel',
            'due_date' => '2026-12-10',
            'status' => 'completed',
        ]);
        $user->tasks()->create([
            'subject_id' => $android->id,
            'title' => 'Préparer TP Android',
            'due_date' => '2026-12-11',
            'status' => 'pending',
        ]);
        $user->tasks()->create([
            'subject_id' => $android->id,
            'title' => 'Réviser API REST',
            'due_date' => '2026-12-12',
            'status' => 'in_progress',
        ]);

        $this->actingAs($user)
            ->get(route('progress.page'))
            ->assertOk()
            ->assertViewHas('taskCount', 3)
            ->assertViewHas('completedTaskCount', 1)
            ->assertViewHas('pendingTaskCount', 1)
            ->assertViewHas('inProgressTaskCount', 1)
            ->assertViewHas('globalPercentage', 33.33)
            ->assertViewHas('subjectProgress', fn ($progress) => $progress->contains(
                fn ($subject) => $subject->name === 'Laravel'
                    && $subject->tasks_count === 1
                    && $subject->completed_tasks_count === 1
                    && (float) $subject->percentage === 100.0
            ) && $progress->contains(
                fn ($subject) => $subject->name === 'Android'
                    && $subject->tasks_count === 2
                    && $subject->completed_tasks_count === 0
                    && (float) $subject->percentage === 0.0
            ))
            ->assertSee('Réviser Laravel')
            ->assertSee('Réviser Laravel')
            ->assertSee('Préparer TP Android')
            ->assertSee('Réviser API REST')
            ->assertSee('Laravel')
            ->assertSee('Android')
            ->assertSee('33.33%');
    }
}

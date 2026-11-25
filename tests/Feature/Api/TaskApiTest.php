<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_all_task_routes_return_401_without_authentication(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->getJson('/api/tasks/1')->assertUnauthorized();
        $this->postJson('/api/tasks', [])->assertUnauthorized();
        $this->putJson('/api/tasks/1', [])->assertUnauthorized();
        $this->deleteJson('/api/tasks/1')->assertUnauthorized();
    }

    public function test_store_creates_a_task_for_the_authenticated_user_and_ignores_user_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/tasks', [
            'title' => 'Réviser les fonctions',
            'description' => 'Relire le chapitre 3',
            'subject_id' => $subject->id,
            'due_date' => '2026-12-10',
            'priority' => 'high',
            'status' => 'in_progress',
            'user_id' => $otherUser->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Réviser les fonctions')
            ->assertJsonPath('data.subject_id', $subject->id)
            ->assertJsonPath('data.due_date', '2026-12-10')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonMissingPath('data.user_id');

        $this->assertDatabaseHas('tasks', [
            'id' => $response->json('data.id'),
            'user_id' => $user->id,
            'subject_id' => $subject->id,
            'title' => 'Réviser les fonctions',
        ]);
        $this->assertDatabaseMissing('tasks', [
            'id' => $response->json('data.id'),
            'user_id' => $otherUser->id,
        ]);
    }

    public function test_store_uses_default_priority_and_status(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/tasks', [
            'title' => 'Lire le cours',
            'due_date' => '2026-12-12',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.priority', 'medium')
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('tasks', [
            'id' => $response->json('data.id'),
            'priority' => 'medium',
            'status' => 'pending',
        ]);
    }

    public function test_index_returns_only_owned_tasks_sorted_by_due_date(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $laterTask = $user->tasks()->create([
            'title' => 'Date plus tardive',
            'due_date' => '2026-12-20',
        ]);
        $earlierTask = $user->tasks()->create([
            'title' => 'Date plus proche',
            'due_date' => '2026-12-10',
        ]);
        $otherUser->tasks()->create([
            'title' => 'Tâche privée',
            'due_date' => '2026-12-01',
        ]);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $earlierTask->id)
            ->assertJsonPath('data.1.id', $laterTask->id)
            ->assertJsonMissing(['title' => 'Tâche privée']);
    }

    public function test_index_applies_subject_status_priority_and_due_date_filters_together(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $otherSubject = $user->subjects()->create(['name' => 'Physique']);

        $matchingTask = $user->tasks()->create([
            'title' => 'Tâche correspondante',
            'subject_id' => $subject->id,
            'due_date' => '2026-12-10',
            'priority' => 'high',
            'status' => 'pending',
        ]);
        $user->tasks()->create([
            'title' => 'Matière différente',
            'subject_id' => $otherSubject->id,
            'due_date' => '2026-12-10',
            'priority' => 'high',
            'status' => 'pending',
        ]);
        $user->tasks()->create([
            'title' => 'Statut différent',
            'subject_id' => $subject->id,
            'due_date' => '2026-12-10',
            'priority' => 'high',
            'status' => 'completed',
        ]);
        $user->tasks()->create([
            'title' => 'Priorité différente',
            'subject_id' => $subject->id,
            'due_date' => '2026-12-10',
            'priority' => 'low',
            'status' => 'pending',
        ]);
        $user->tasks()->create([
            'title' => 'Date différente',
            'subject_id' => $subject->id,
            'due_date' => '2026-12-11',
            'priority' => 'high',
            'status' => 'pending',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?'.http_build_query([
            'subject_id' => $subject->id,
            'status' => 'pending',
            'priority' => 'high',
            'due_date' => '2026-12-10',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingTask->id);
    }

    public function test_index_filters_tasks_by_title_search(): void
    {
        $user = User::factory()->create();
        $matchingTask = $user->tasks()->create([
            'title' => 'Réviser les fonctions',
            'due_date' => '2026-12-10',
        ]);
        $user->tasks()->create([
            'title' => 'Lire le cours de biologie',
            'due_date' => '2026-12-11',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?search=fonctions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingTask->id);
    }

    public function test_index_sorts_tasks_by_latest_due_date_when_requested(): void
    {
        $user = User::factory()->create();
        $earlierTask = $user->tasks()->create([
            'title' => 'Échéance proche',
            'due_date' => '2026-12-10',
        ]);
        $laterTask = $user->tasks()->create([
            'title' => 'Échéance éloignée',
            'due_date' => '2026-12-20',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?due_date_order=desc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $laterTask->id)
            ->assertJsonPath('data.1.id', $earlierTask->id);
    }

    public function test_index_returns_422_for_an_invalid_due_date_sort_order(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/tasks?due_date_order=random')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['due_date_order']);
    }

    public function test_index_returns_422_when_filtering_by_another_users_subject(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $foreignSubject = $otherUser->subjects()->create(['name' => 'Privée']);
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?subject_id='.$foreignSubject->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subject_id']);
    }

    public function test_show_returns_an_owned_task(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Préparer un exposé',
            'due_date' => '2026-12-15',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/'.$task->id)
            ->assertOk()
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.title', 'Préparer un exposé');
    }

    public function test_update_changes_an_owned_task(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Histoire']);
        $task = $user->tasks()->create([
            'title' => 'Ancien titre',
            'due_date' => '2026-12-15',
        ]);
        Sanctum::actingAs($user);

        $this->putJson('/api/tasks/'.$task->id, [
            'title' => 'Nouveau titre',
            'subject_id' => $subject->id,
            'due_date' => '2026-12-18',
            'priority' => 'high',
            'status' => 'completed',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Nouveau titre')
            ->assertJsonPath('data.subject_id', $subject->id)
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $user->id,
            'title' => 'Nouveau titre',
            'due_date' => '2026-12-18 00:00:00',
        ]);
    }

    public function test_patch_updates_only_the_provided_task_fields(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'À terminer',
            'due_date' => '2026-12-15',
            'priority' => 'low',
        ]);
        Sanctum::actingAs($user);

        $this->patchJson('/api/tasks/'.$task->id, ['status' => 'in_progress'])
            ->assertOk()
            ->assertJsonPath('data.title', 'À terminer')
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.priority', 'low');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'À terminer',
            'status' => 'in_progress',
        ]);
    }

    public function test_delete_removes_an_owned_task_and_returns_204(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'À supprimer',
            'due_date' => '2026-12-15',
        ]);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/tasks/'.$task->id)->assertNoContent();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_user_cannot_read_update_or_delete_another_users_task(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $task = $otherUser->tasks()->create([
            'title' => 'Tâche privée',
            'due_date' => '2026-12-15',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/'.$task->id)->assertNotFound();
        $this->putJson('/api/tasks/'.$task->id, [
            'title' => 'Tentative',
            'due_date' => '2026-12-15',
        ])->assertNotFound();
        $this->deleteJson('/api/tasks/'.$task->id)->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $otherUser->id,
            'title' => 'Tâche privée',
        ]);
    }

    public function test_store_requires_title_and_due_date(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/tasks', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'due_date']);
    }

    public function test_store_rejects_invalid_title_description_and_due_date_types(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/tasks', [
            'title' => ['not', 'a', 'string'],
            'description' => ['not', 'a', 'string'],
            'due_date' => 'not-a-date',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description', 'due_date']);
    }

    public function test_store_rejects_a_title_longer_than_255_characters(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/tasks', [
            'title' => str_repeat('a', 256),
            'due_date' => '2026-12-15',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    public function test_store_rejects_an_invalid_priority(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/tasks', [
            'title' => 'Réviser',
            'due_date' => '2026-12-15',
            'priority' => 'urgent',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_store_rejects_an_invalid_status(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/tasks', [
            'title' => 'Réviser',
            'due_date' => '2026-12-15',
            'status' => 'cancelled',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_store_rejects_a_subject_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $foreignSubject = $otherUser->subjects()->create(['name' => 'Matière privée']);
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', [
            'title' => 'Réviser',
            'subject_id' => $foreignSubject->id,
            'due_date' => '2026-12-15',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subject_id']);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_update_rejects_a_subject_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $foreignSubject = $otherUser->subjects()->create(['name' => 'Matière privée']);
        $task = $user->tasks()->create([
            'title' => 'Réviser',
            'due_date' => '2026-12-15',
        ]);
        Sanctum::actingAs($user);

        $this->patchJson('/api/tasks/'.$task->id, ['subject_id' => $foreignSubject->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subject_id']);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $user->id,
            'subject_id' => null,
        ]);
    }
}

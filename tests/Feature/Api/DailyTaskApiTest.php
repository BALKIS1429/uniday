<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DailyTaskApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_create_returns_defaults_and_ignores_the_submitted_user_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/daily-tasks', [
            'title' => 'Relire le cours',
            'task_date' => '2026-11-25',
            'user_id' => $otherUser->id,
        ])->assertCreated()
            ->assertJsonPath('data.priority', 'medium')
            ->assertJsonPath('data.is_completed', false);

        $this->assertDatabaseHas('daily_tasks', [
            'user_id' => $user->id,
            'title' => 'Relire le cours',
        ]);
    }

    public function test_another_users_daily_task_is_not_visible_or_modifiable(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $task = $owner->dailyTasks()->create([
            'title' => 'Tâche privée',
            'task_date' => '2026-11-25',
        ]);
        Sanctum::actingAs($otherUser);

        $this->getJson("/api/daily-tasks/{$task->id}")->assertNotFound();
        $this->patchJson("/api/daily-tasks/{$task->id}", [
            'title' => 'Modification interdite',
        ])->assertNotFound();
        $this->deleteJson("/api/daily-tasks/{$task->id}")->assertNotFound();
    }
}

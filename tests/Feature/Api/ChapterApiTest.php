<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChapterApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_create_returns_database_defaults_for_optional_fields(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        Sanctum::actingAs($user);

        $this->postJson('/api/chapters', [
            'subject_id' => $subject->id,
            'title' => 'Algèbre',
            'estimated_minutes' => 60,
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Algèbre')
            ->assertJsonPath('data.progress_percentage', 0)
            ->assertJsonPath('data.position', 0);
    }

    public function test_create_rejects_a_subject_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherSubject = $otherUser->subjects()->create(['name' => 'Physique']);
        Sanctum::actingAs($user);

        $this->postJson('/api/chapters', [
            'subject_id' => $otherSubject->id,
            'title' => 'Chapitre privé',
            'estimated_minutes' => 60,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['subject_id']);
    }
}

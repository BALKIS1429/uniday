<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudyStatisticApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_store_requires_a_date_and_ignores_the_submitted_user_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/study-statistics', [
            'stat_date' => '2026-11-25',
            'total_study_minutes' => 90,
            'user_id' => $otherUser->id,
        ])->assertCreated()
            ->assertJsonPath('data.total_study_minutes', 90)
            ->assertJsonPath('data.sessions_count', 0);

        $stat = $user->studyStatistics()->firstOrFail();

        $this->assertSame($user->id, $stat->user_id);
        $this->assertSame('2026-11-25', $stat->stat_date->toDateString());
        $this->assertSame(90, $stat->total_study_minutes);
        $this->assertSame(0, $stat->sessions_count);
    }

    public function test_store_rejects_duplicate_dates_for_the_same_user(): void
    {
        $user = User::factory()->create();
        $user->studyStatistics()->create([
            'stat_date' => '2026-11-25',
            'total_study_minutes' => 60,
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/study-statistics', [
            'stat_date' => '2026-11-25',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['stat_date']);
    }

    public function test_user_cannot_read_another_users_statistic(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $stat = $owner->studyStatistics()->create([
            'stat_date' => '2026-11-25',
            'total_study_minutes' => 60,
        ]);
        Sanctum::actingAs($otherUser);

        $this->getJson("/api/study-statistics/{$stat->id}")->assertNotFound();
        $this->putJson("/api/study-statistics/{$stat->id}", [
            'total_study_minutes' => 120,
        ])->assertNotFound();
        $this->deleteJson("/api/study-statistics/{$stat->id}")->assertNotFound();
    }
}

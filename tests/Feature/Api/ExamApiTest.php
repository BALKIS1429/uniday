<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExamApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_user_can_edit_a_past_exam_without_changing_its_date(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $exam = $user->exams()->create([
            'subject_id' => $subject->id,
            'exam_date' => '2026-11-10',
            'exam_type' => 'Partiel',
        ]);
        Sanctum::actingAs($user);

        $this->putJson("/api/exams/{$exam->id}", [
            'subject_id' => $subject->id,
            'exam_date' => '2026-11-10',
            'exam_type' => 'Partiel corrigé',
        ])->assertOk()
            ->assertJsonPath('data.exam_type', 'Partiel corrigé');

        $this->assertDatabaseHas('exams', [
            'id' => $exam->id,
            'exam_type' => 'Partiel corrigé',
        ]);
    }

    public function test_user_cannot_move_an_exam_to_a_different_past_date(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $exam = $user->exams()->create([
            'subject_id' => $subject->id,
            'exam_date' => '2026-11-10',
            'exam_type' => 'Partiel',
        ]);
        Sanctum::actingAs($user);

        $this->putJson("/api/exams/{$exam->id}", [
            'subject_id' => $subject->id,
            'exam_date' => '2026-11-11',
            'exam_type' => 'Partiel',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['exam_date']);

        $this->assertSame('2026-11-10', $exam->fresh()->exam_date->toDateString());
    }

    public function test_user_cannot_create_an_exam_in_the_past(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        Sanctum::actingAs($user);

        $this->postJson('/api/exams', [
            'subject_id' => $subject->id,
            'exam_date' => '2026-11-10',
            'exam_type' => 'Partiel',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['exam_date']);
    }

    public function test_another_users_exam_is_not_visible_or_modifiable(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $owner->subjects()->create(['name' => 'Mathématiques']);
        $otherSubject = $otherUser->subjects()->create(['name' => 'Physique']);
        $exam = $owner->exams()->create([
            'subject_id' => $subject->id,
            'exam_date' => '2026-12-10',
            'exam_type' => 'Final',
        ]);
        Sanctum::actingAs($otherUser);

        $this->getJson("/api/exams/{$exam->id}")->assertNotFound();
        $this->putJson("/api/exams/{$exam->id}", [
            'subject_id' => $otherSubject->id,
            'exam_date' => '2026-12-10',
            'exam_type' => 'Final',
        ])->assertNotFound();
        $this->deleteJson("/api/exams/{$exam->id}")->assertNotFound();
    }
}

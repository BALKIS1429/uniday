<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudyPlannerPageControllerTest extends TestCase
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
        $this->get(route('planner.page'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_the_planner_interface(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('planner.page'))
            ->assertOk()
            ->assertViewIs('planner.index')
            ->assertSee('Smart Study Planner')
            ->assertSee('/api/study-sessions');
    }

    public function test_user_can_create_and_complete_a_study_session_without_losing_history(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Physique']);
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/study-sessions', [
            'subject_id' => $subject->id,
            'title' => 'Révision des forces',
            'session_date' => '2026-12-01',
            'start_time' => '18:30',
            'duration_minutes' => 90,
            'notes' => 'Faire les exercices',
        ])->assertCreated();

        $created->assertJsonPath('data.title', 'Révision des forces')
            ->assertJsonPath('data.status', 'planned')
            ->assertJsonPath('data.duration_minutes', 90);

        $sessionId = $created->json('data.id');

        $this->getJson('/api/study-sessions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Révision des forces');

        $this->putJson("/api/study-sessions/$sessionId", [
            'title' => 'Révision terminée',
            'subject_id' => $subject->id,
            'session_date' => '2026-12-01',
            'start_time' => '19:00',
            'duration_minutes' => 60,
            'status' => 'completed',
        ])->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('study_sessions', [
            'id' => $sessionId,
            'user_id' => $user->id,
            'title' => 'Révision terminée',
            'status' => 'completed',
        ]);

        $this->deleteJson("/api/study-sessions/$sessionId")
            ->assertConflict();

        $this->assertDatabaseHas('study_sessions', [
            'id' => $sessionId,
            'user_id' => $user->id,
            'status' => 'completed',
        ]);
    }

    public function test_manual_creation_with_a_start_time_persists_the_session(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'title' => 'Séance manuelle avec heure',
            'subject_id' => null,
            'chapter_id' => null,
            'exam_id' => null,
            'session_date' => '2026-12-05',
            'start_time' => '18:30',
            'duration_minutes' => 60,
            'status' => 'planned',
            'notes' => null,
        ];

        $this->postJson('/api/study-sessions', $payload)
            ->assertCreated()
            ->assertJsonPath('data.title', 'Séance manuelle avec heure')
            ->assertJsonPath('data.start_time', '18:30')
            ->assertJsonPath('data.origin', 'manual');

        $this->assertDatabaseHas('study_sessions', [
            'user_id' => $user->id,
            'title' => 'Séance manuelle avec heure',
            'start_time' => '18:30',
            'status' => 'planned',
        ]);

        $this->getJson('/api/study-sessions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.start_time', '18:30');
    }

    public function test_manual_creation_requires_a_start_time(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/study-sessions', [
            'title' => 'Séance sans heure',
            'session_date' => '2026-12-05',
            'duration_minutes' => 60,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time']);
    }

    public function test_user_can_delete_an_uncompleted_study_session(): void
    {
        $user = User::factory()->create();
        $session = $user->studySessions()->create([
            'title' => 'Séance à supprimer',
            'session_date' => '2026-12-04',
            'start_time' => '10:00',
            'duration_minutes' => 45,
        ]);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/study-sessions/$session->id")
            ->assertNoContent();

        $this->assertDatabaseMissing('study_sessions', ['id' => $session->id]);
    }

    public function test_other_user_sessions_are_not_visible_or_modifiable(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $session = $owner->studySessions()->create([
            'title' => 'Session privée',
            'session_date' => '2026-12-02',
            'start_time' => '10:00',
            'duration_minutes' => 45,
        ]);
        Sanctum::actingAs($otherUser);

        $this->getJson("/api/study-sessions/$session->id")
            ->assertNotFound();
        $this->putJson("/api/study-sessions/$session->id", [
            'title' => 'Modification interdite',
            'session_date' => '2026-12-02',
            'start_time' => '10:00',
            'duration_minutes' => 45,
        ])->assertNotFound();
        $this->deleteJson("/api/study-sessions/$session->id")
            ->assertNotFound();
    }

    public function test_store_rejects_invalid_duration_and_foreign_subject(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $foreignSubject = $otherUser->subjects()->create(['name' => 'Autre matière']);
        Sanctum::actingAs($user);

        $this->postJson('/api/study-sessions', [
            'title' => 'Test',
            'subject_id' => $foreignSubject->id,
            'session_date' => '2026-12-03',
            'start_time' => '14:00',
            'duration_minutes' => 5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['subject_id', 'duration_minutes']);
    }

    public function test_store_rejects_a_chapter_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $otherChapter = $otherUser->subjects()->create(['name' => 'Physique'])
            ->chapters()
            ->create([
                'title' => 'Chapitre privé',
                'estimated_minutes' => 60,
                'position' => 1,
            ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/study-sessions', [
            'title' => 'Séance',
            'subject_id' => $subject->id,
            'chapter_id' => $otherChapter->id,
            'session_date' => '2026-12-03',
            'start_time' => '14:00',
            'duration_minutes' => 60,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['chapter_id']);
    }

    public function test_store_rejects_a_chapter_from_a_different_subject(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $otherSubject = $user->subjects()->create(['name' => 'Physique']);
        $otherChapter = $otherSubject->chapters()->create([
            'title' => 'Chapitre de physique',
            'estimated_minutes' => 60,
            'position' => 1,
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/study-sessions', [
            'title' => 'Séance',
            'subject_id' => $subject->id,
            'chapter_id' => $otherChapter->id,
            'session_date' => '2026-12-03',
            'start_time' => '14:00',
            'duration_minutes' => 60,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['chapter_id']);
    }

    public function test_store_rejects_an_exam_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $otherSubject = $otherUser->subjects()->create(['name' => 'Physique']);
        $otherExam = $otherUser->exams()->create([
            'subject_id' => $otherSubject->id,
            'exam_date' => '2026-12-10',
            'exam_type' => 'Final',
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/study-sessions', [
            'title' => 'Séance',
            'subject_id' => $subject->id,
            'exam_id' => $otherExam->id,
            'session_date' => '2026-12-03',
            'start_time' => '14:00',
            'duration_minutes' => 60,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['exam_id']);
    }

    public function test_store_rejects_a_session_scheduled_on_or_after_the_linked_exam(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $exam = $user->exams()->create([
            'subject_id' => $subject->id,
            'exam_date' => '2026-12-10',
            'exam_type' => 'Final',
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/study-sessions', [
            'title' => 'Séance',
            'subject_id' => $subject->id,
            'exam_id' => $exam->id,
            'session_date' => '2026-12-10',
            'start_time' => '14:00',
            'duration_minutes' => 60,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['session_date']);
    }

    public function test_store_rejects_an_overlapping_session(): void
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Mathématiques']);
        $user->studySessions()->create([
            'subject_id' => $subject->id,
            'title' => 'Séance existante',
            'session_date' => '2026-12-03',
            'start_time' => '10:00',
            'duration_minutes' => 60,
            'status' => 'planned',
        ]);
        Sanctum::actingAs($user);

        $this->postJson('/api/study-sessions', [
            'title' => 'Séance en conflit',
            'subject_id' => $subject->id,
            'session_date' => '2026-12-03',
            'start_time' => '10:30',
            'duration_minutes' => 60,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time']);
    }
}

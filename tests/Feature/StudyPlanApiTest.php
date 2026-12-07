<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Exam;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudyPlanApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');

        $connection = DB::connection();
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    public function test_generate_and_reorganize_require_authentication(): void
    {
        $this->postJson('/api/study-plans/generate')->assertUnauthorized();
        $this->postJson('/api/study-plans/reorganize')->assertUnauthorized();
    }

    public function test_generate_creates_planned_sessions_from_availability_and_chapters(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user, $subject, $chapter, $exam] = $this->makePlanContext();

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 2)
            ->assertJsonPath('data.reused_count', 0)
            ->assertJsonPath('data.planned_minutes', 90);

        $this->assertDatabaseCount('study_sessions', 2);
        $this->assertDatabaseHas('study_sessions', [
            'user_id' => $user->id,
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'exam_id' => $exam->id,
            'status' => 'planned',
            'origin' => 'generated',
        ]);

        $sessions = $user->studySessions()->orderBy('start_time')->get();

        $this->assertSame(['09:00', '09:55'], $sessions
            ->pluck('start_time')
            ->map(fn (string $time): string => substr($time, 0, 5))
            ->all());
        $this->assertSame([45, 45], $sessions->pluck('duration_minutes')->all());
    }

    public function test_generate_fits_a_session_into_a_short_availability_window(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user] = $this->makePlanContext(estimatedMinutes: 60);

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '09:30',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 1)
            ->assertJsonPath('data.planned_minutes', 30);

        $session = $user->studySessions()->firstOrFail();

        $this->assertSame(30, $session->duration_minutes);
        $this->assertSame('09:00', substr($session->start_time, 0, 5));

        $this->assertContains(
            'Temps disponible insuffisant pour Mathématiques : 30 minutes restent à planifier avant le 30/11/2026.',
            $response->json('data.warnings')
        );
    }

    public function test_generate_reuses_existing_sessions_instead_of_creating_duplicates(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user] = $this->makePlanContext();

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 2)
            ->assertJsonPath('data.reused_count', 0);

        $sessionIds = $user->studySessions()->orderBy('id')->pluck('id')->all();

        $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 0)
            ->assertJsonPath('data.reused_count', 2);

        $this->assertSame($sessionIds, $user->studySessions()->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseCount('study_sessions', 2);
    }

    public function test_generate_without_availability_does_not_supersede_existing_sessions(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user] = $this->makePlanContext();

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/study-plans/generate')->assertOk();

        $this->assertSame(2, $user->studySessions()->whereNull('superseded_at')->count());

        $user->studyAvailabilities()->delete();

        $response = $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 0)
            ->assertJsonPath('data.reused_count', 0);

        $warnings = $response->json('data.warnings');

        $this->assertContains(
            'Configurez vos disponibilités hebdomadaires avant de générer le planning.',
            $warnings
        );
        $this->assertSame(0, $user->studySessions()->whereNotNull('superseded_at')->count());
        $this->assertSame(2, $user->studySessions()->whereNull('superseded_at')->count());
    }

    public function test_reorganize_preserves_completed_sessions_and_avoids_their_slots(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user, $subject, , $exam] = $this->makePlanContext();

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $completed = $user->studySessions()->create([
            'subject_id' => $subject->id,
            'exam_id' => $exam->id,
            'title' => 'Séance terminée',
            'session_date' => '2026-11-25',
            'start_time' => '09:00',
            'duration_minutes' => 45,
            'status' => 'completed',
            'origin' => 'generated',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/study-plans/reorganize')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 2)
            ->assertJsonPath('data.reused_count', 0);

        $completed->refresh();

        $this->assertSame('completed', $completed->status);
        $this->assertNull($completed->superseded_at);
        $this->assertSame(2, $user->studySessions()->where('status', 'planned')->count());

        $plannedStarts = $user->studySessions()
            ->where('status', 'planned')
            ->orderBy('start_time')
            ->pluck('start_time')
            ->map(fn (string $time): string => substr($time, 0, 5))
            ->all();

        $this->assertNotContains('09:00', $plannedStarts);
        $this->assertSame(['10:05', '11:00'], $plannedStarts);
    }

    public function test_generate_without_availability_returns_a_clear_message_and_no_sessions(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user] = $this->makePlanContext();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 0)
            ->assertJsonPath('data.reused_count', 0);

        $this->assertStringContainsString(
            'Aucune séance n’a été générée.',
            $response->json('data.message')
        );
        $this->assertStringNotContainsString(
            'Le planning a été généré',
            $response->json('data.message')
        );
        $this->assertContains(
            'Configurez vos disponibilités hebdomadaires avant de générer le planning.',
            $response->json('data.warnings')
        );
        $this->assertDatabaseCount('study_sessions', 0);
    }

    public function test_generate_plans_a_subject_without_a_future_exam_on_a_default_horizon(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        $user = User::factory()->create();
        $subject = $user->subjects()->create([
            'name' => 'Histoire',
            'difficulty' => 'medium',
        ]);
        $subject->chapters()->create([
            'title' => 'Chapitre sans examen',
            'estimated_minutes' => 60,
            'progress_percentage' => 0,
            'position' => 1,
        ]);

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 2)
            ->assertJsonPath('data.reused_count', 0)
            ->assertJsonPath('data.planned_minutes', 60);

        $this->assertContains(
            "Aucun examen futur n'est défini pour Histoire. Les séances seront planifiées sur un horizon de 14 jours.",
            $response->json('data.warnings')
        );
        $this->assertStringNotContainsString(
            'Aucune séance n',
            $response->json('data.message')
        );
        $this->assertDatabaseCount('study_sessions', 2);
        $this->assertSame(
            ['2026-11-25', '2026-11-25'],
            $user->studySessions()
                ->orderBy('id')
                ->get()
                ->map(fn ($session): string => $session->session_date->toDateString())
                ->all()
        );
    }

    public function test_generate_plans_multiple_subjects_even_when_one_has_no_future_exam(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        $user = User::factory()->create();

        $math = $user->subjects()->create([
            'name' => 'Mathématiques',
            'difficulty' => 'medium',
        ]);
        $math->chapters()->create([
            'title' => 'Algèbre',
            'estimated_minutes' => 90,
            'progress_percentage' => 0,
            'position' => 1,
        ]);
        $mathExam = $user->exams()->create([
            'subject_id' => $math->id,
            'exam_date' => '2026-11-30',
            'exam_type' => 'Final',
        ]);

        $history = $user->subjects()->create([
            'name' => 'Histoire',
            'difficulty' => 'medium',
        ]);
        $history->chapters()->create([
            'title' => 'Révolution',
            'estimated_minutes' => 60,
            'progress_percentage' => 0,
            'position' => 1,
        ]);

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '13:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 4)
            ->assertJsonPath('data.reused_count', 0)
            ->assertJsonPath('data.planned_minutes', 150);

        $this->assertSame(2, $user->studySessions()->where('subject_id', $math->id)->count());
        $this->assertSame(2, $user->studySessions()->where('subject_id', $history->id)->count());
        $this->assertSame(2, $user->studySessions()->where('exam_id', $mathExam->id)->count());

        $this->assertContains(
            "Aucun examen futur n'est défini pour Histoire. Les séances seront planifiées sur un horizon de 14 jours.",
            $response->json('data.warnings')
        );
        $this->assertStringNotContainsString(
            'Aucune séance n',
            $response->json('data.message')
        );
    }

    public function test_generate_avoids_existing_manual_and_completed_sessions(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user, $subject, $chapter, $exam] = $this->makePlanContext(estimatedMinutes: 90);

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $manual = $user->studySessions()->create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'exam_id' => $exam->id,
            'title' => 'Séance manuelle',
            'session_date' => '2026-11-25',
            'start_time' => '09:00',
            'duration_minutes' => 60,
            'status' => 'planned',
            'origin' => 'manual',
        ]);

        $completed = $user->studySessions()->create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'exam_id' => $exam->id,
            'title' => 'Séance terminée',
            'session_date' => '2026-11-25',
            'start_time' => '10:00',
            'duration_minutes' => 45,
            'status' => 'completed',
            'origin' => 'manual',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 1)
            ->assertJsonPath('data.reused_count', 0)
            ->assertJsonPath('data.planned_minutes', 45);

        $manual->refresh();
        $completed->refresh();

        $this->assertSame('planned', $manual->status);
        $this->assertSame('manual', $manual->origin);
        $this->assertNull($manual->superseded_at);
        $this->assertSame('completed', $completed->status);
        $this->assertNull($completed->superseded_at);

        $generated = $user->studySessions()
            ->where('origin', 'generated')
            ->firstOrFail();

        $this->assertSame('11:05', substr($generated->start_time, 0, 5));

        $sessions = $user->studySessions()
            ->whereNull('superseded_at')
            ->orderBy('start_time')
            ->get();

        $previousEnd = null;

        foreach ($sessions as $session) {
            $start = Carbon::parse(
                $session->session_date->toDateString().' '.$session->start_time
            );

            if ($previousEnd !== null) {
                $this->assertTrue($start->greaterThanOrEqualTo($previousEnd));
            }

            $previousEnd = $start->copy()->addMinutes($session->duration_minutes);
        }
    }

    public function test_repeated_generation_does_not_duplicate_existing_manual_sessions(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user, $subject, $chapter, $exam] = $this->makePlanContext(estimatedMinutes: 90);

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $manual = $user->studySessions()->create([
            'subject_id' => $subject->id,
            'chapter_id' => $chapter->id,
            'exam_id' => $exam->id,
            'title' => 'Séance manuelle',
            'session_date' => '2026-11-25',
            'start_time' => '09:00',
            'duration_minutes' => 60,
            'status' => 'planned',
            'origin' => 'manual',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 2)
            ->assertJsonPath('data.reused_count', 0);

        $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 0)
            ->assertJsonPath('data.reused_count', 2);

        $this->assertSame(1, $user->studySessions()->where('origin', 'manual')->count());
        $this->assertSame(2, $user->studySessions()->where('origin', 'generated')->count());
        $this->assertSame(3, $user->studySessions()->count());

        $manual->refresh();

        $this->assertSame('planned', $manual->status);
        $this->assertNull($manual->superseded_at);
    }

    public function test_generate_reports_when_availability_does_not_cover_the_planning_window(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        $user = User::factory()->create();
        $subject = $user->subjects()->create([
            'name' => 'Mathématiques',
            'difficulty' => 'medium',
        ]);
        $subject->chapters()->create([
            'title' => 'Algèbre',
            'estimated_minutes' => 90,
            'progress_percentage' => 0,
            'position' => 1,
        ]);
        $user->exams()->create([
            'subject_id' => $subject->id,
            'exam_date' => '2026-11-26',
            'exam_type' => 'Final',
        ]);

        $user->studyAvailabilities()->create([
            'weekday' => 4,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/study-plans/generate')
            ->assertOk()
            ->assertJsonPath('data.generated_count', 0)
            ->assertJsonPath('data.reused_count', 0);

        $this->assertStringContainsString(
            'Aucune séance n’a été générée.',
            $response->json('data.message')
        );

        $warnings = $response->json('data.warnings');

        $this->assertTrue(
            collect($warnings)->contains(
                fn (string $warning): bool => str_contains(
                    $warning,
                    "Aucune séance n'a pu être placée dans vos disponibilités avant le 25/11/2026."
                )
            )
        );
        $this->assertDatabaseCount('study_sessions', 0);
    }

    public function test_generate_does_not_modify_another_users_sessions(): void
    {
        $this->travelTo('2026-11-25 08:00:00');

        [$user] = $this->makePlanContext();

        $user->studyAvailabilities()->create([
            'weekday' => 3,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $otherUser = User::factory()->create();
        $otherSession = $otherUser->studySessions()->create([
            'title' => 'Séance privée',
            'session_date' => '2026-11-25',
            'start_time' => '09:00',
            'duration_minutes' => 45,
            'status' => 'planned',
            'origin' => 'generated',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/study-plans/generate')->assertOk();

        $otherSession->refresh();

        $this->assertSame('planned', $otherSession->status);
        $this->assertNull($otherSession->superseded_at);
    }

    /**
     * @return array{0: User, 1: Subject, 2: Chapter, 3: Exam}
     */
    private function makePlanContext(int $estimatedMinutes = 90): array
    {
        $user = User::factory()->create();
        $subject = $user->subjects()->create([
            'name' => 'Mathématiques',
            'difficulty' => 'medium',
        ]);
        $chapter = $subject->chapters()->create([
            'title' => 'Algèbre',
            'estimated_minutes' => $estimatedMinutes,
            'progress_percentage' => 0,
            'position' => 1,
        ]);
        $exam = $user->exams()->create([
            'subject_id' => $subject->id,
            'exam_date' => '2026-11-30',
            'exam_type' => 'Final',
        ]);

        return [$user, $subject, $chapter, $exam];
    }
}

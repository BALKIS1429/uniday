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

        $subject = $user->subjects()->create([
            'name' => 'Mathématiques',
        ]);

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

        $otherUser->subjects()->create([
            'name' => 'Matière privée',
        ]);

        $otherUser->tasks()->create([
            'title' => 'Devoir privé',
            'due_date' => '2026-12-11',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard')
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
            ->assertViewHas('completedStudySessionCount', 0)
            ->assertViewHas('totalStudyHours', 0)
            ->assertViewHas('currentStreak', 0)
            ->assertSee('Aucun devoir à venir')
            ->assertSee('Commencez par ajouter votre premier devoir.');
    }

    public function test_dashboard_reports_real_study_hours_and_streak_from_completed_sessions(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        foreach (['2026-11-23', '2026-11-24', '2026-11-25'] as $date) {
            $user->studySessions()->create([
                'title' => 'Session '.$date,
                'session_date' => $date,
                'start_time' => '09:00',
                'duration_minutes' => 60,
                'status' => 'completed',
            ]);
        }

        $user->studySessions()->create([
            'title' => 'Session planifiée',
            'session_date' => '2026-11-25',
            'start_time' => '14:00',
            'duration_minutes' => 120,
            'status' => 'planned',
        ]);

        $otherUser->studySessions()->create([
            'title' => 'Session privée',
            'session_date' => '2026-11-25',
            'start_time' => '09:00',
            'duration_minutes' => 180,
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('completedStudySessionCount', 3)
            ->assertViewHas('totalStudyHours', 3.0)
            ->assertViewHas('currentStreak', 3)
            ->assertSee('3 h')
            ->assertSee('3 jours')
            ->assertDontSee('Session privée');
    }

    public function test_dashboard_reports_today_tasks_sessions_and_month_activity(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $user = User::factory()->create();
        $subject = $user->subjects()->create(['name' => 'Architecture']);

        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Devoir du jour',
            'due_date' => '2026-11-25',
            'status' => 'pending',
            'priority' => 'high',
        ]);
        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Devoir terminé ce mois',
            'due_date' => '2026-11-20',
            'status' => 'completed',
            'priority' => 'medium',
        ]);
        $user->tasks()->create([
            'subject_id' => $subject->id,
            'title' => 'Devoir en retard',
            'due_date' => '2026-11-24',
            'status' => 'in_progress',
            'priority' => 'medium',
        ]);
        $user->studySessions()->create([
            'subject_id' => $subject->id,
            'title' => 'Révision du jour',
            'session_date' => '2026-11-25',
            'start_time' => '14:00',
            'duration_minutes' => 45,
            'status' => 'planned',
        ]);
        $user->studySessions()->create([
            'subject_id' => $subject->id,
            'title' => 'Séance terminée ce mois',
            'session_date' => '2026-11-20',
            'start_time' => '09:00',
            'duration_minutes' => 90,
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('todayTasks', fn ($tasks) => $tasks->contains('title', 'Devoir du jour'))
            ->assertViewHas('todayStudySessions', fn ($sessions) => $sessions->contains('title', 'Révision du jour'))
            ->assertViewHas('overdueTaskCount', 1)
            ->assertViewHas('monthCompletedTasks', 1)
            ->assertViewHas('monthStudyHours', 1.5)
            ->assertSee('Devoir du jour')
            ->assertSee('Révision du jour');
    }

    public function test_streak_continues_from_yesterday_and_stops_at_a_gap(): void
    {
        $this->travelTo('2026-11-25 10:00:00');

        $user = User::factory()->create();

        foreach (['2026-11-22', '2026-11-23', '2026-11-24', '2026-11-26'] as $date) {
            $user->studySessions()->create([
                'title' => 'Session '.$date,
                'session_date' => $date,
                'start_time' => '09:00',
                'duration_minutes' => 60,
                'status' => 'completed',
            ]);
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('completedStudySessionCount', 4)
            ->assertViewHas('totalStudyHours', 4.0)
            ->assertViewHas('currentStreak', 3);
    }
}

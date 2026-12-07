<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudyPlanGenerator
{
    private const int SESSION_MINUTES = 45;

    private const int BREAK_MINUTES = 10;

    private const int MIN_SESSION_MINUTES = 15;

    /**
     * When a subject has no future exam, keep planning it for a limited
     * horizon instead of excluding it from the whole generation.
     */
    private const int DEFAULT_PLANNING_DAYS = 14;

    /**
     * Generate the study plan while serializing concurrent requests for the same user.
     *
     * @return array{
     *     message: string,
     *     generated_count: int,
     *     reused_count: int,
     *     planned_minutes: int,
     *     priority_scores: array<int, array{subject_id: int, subject: string, exam_date: string, score: float}>,
     *     warnings: array<int, string>
     * }
     */
    public function generate(User $user, bool $reorganize = false): array
    {
        return Cache::lock('study-plan-generate:'.$user->getKey(), 60)
            ->block(10, fn (): array => $this->buildPlan($user, $reorganize));
    }

    /**
     * Tasks contribute to priority only; revision sessions are always linked to chapters.
     *
     * @return array{
     *     message: string,
     *     generated_count: int,
     *     reused_count: int,
     *     planned_minutes: int,
     *     priority_scores: array<int, array{subject_id: int, subject: string, exam_date: string, score: float}>,
     *     warnings: array<int, string>
     * }
     */
    private function buildPlan(User $user, bool $reorganize = false): array
    {
        return DB::transaction(function () use ($user, $reorganize): array {
            $today = today()->startOfDay();
            $now = now();

            $subjects = $user->subjects()
                ->with([
                    'chapters',
                    'exams',
                    'tasks' => fn ($query) => $query
                        ->whereIn('status', ['pending', 'in_progress'])
                        ->orderBy('due_date')
                        ->orderBy('id'),
                ])
                ->orderBy('id')
                ->get();

            $availabilityByWeekday = $user->studyAvailabilities()
                ->orderBy('weekday')
                ->orderBy('start_time')
                ->get()
                ->groupBy('weekday');

            $completedMinutesByChapter = $user->studySessions()
                ->where('status', 'completed')
                ->whereNotNull('chapter_id')
                ->select('chapter_id')
                ->selectRaw('SUM(duration_minutes) as completed_minutes')
                ->groupBy('chapter_id')
                ->pluck('completed_minutes', 'chapter_id');

            $warnings = [];
            $workloads = [];
            $priorities = [];

            foreach ($subjects as $subject) {
                $exam = $subject->exams->first(
                    fn (Exam $candidate): bool => $candidate->exam_date->startOfDay()->greaterThan($today)
                );

                if ($subject->chapters->isEmpty()) {
                    if ($exam !== null) {
                        $warnings[] = "Ajoutez des chapitres à {$subject->name} avant de générer des séances.";
                    }

                    continue;
                }

                $chapterWorkloads = [];

                foreach ($subject->chapters as $chapter) {
                    $estimatedMinutes = max(15, $chapter->estimated_minutes);
                    $completedMinutes = (int) ($completedMinutesByChapter[$chapter->id] ?? 0);

                    $sessionProgress = min(
                        100,
                        (int) floor($completedMinutes / $estimatedMinutes * 100)
                    );

                    $effectiveProgress = max(
                        $chapter->progress_percentage,
                        $sessionProgress
                    );

                    $remainingMinutes = (int) ceil(
                        $estimatedMinutes * (100 - $effectiveProgress) / 100
                    );

                    if ($remainingMinutes <= 0) {
                        continue;
                    }

                    $remainingMinutes = max(
                        self::MIN_SESSION_MINUTES,
                        (int) (ceil($remainingMinutes / 15) * 15)
                    );

                    $chapterWorkloads[] = [
                        'chapter' => $chapter,
                        'remaining_minutes' => $remainingMinutes,
                        'initial_minutes' => $remainingMinutes,
                    ];
                }

                if ($chapterWorkloads === []) {
                    if ($exam !== null) {
                        $warnings[] = "Tous les chapitres de {$subject->name} sont déjà terminés.";
                    }

                    continue;
                }

                /*
                 * A subject without a future exam is still eligible: it is
                 * planned over a default horizon instead of being skipped.
                 * Subjects with an exam are planned before that exam.
                 */
                $deadline = $exam !== null
                    ? $exam->exam_date->copy()->subDay()->startOfDay()
                    : $today->copy()->addDays(self::DEFAULT_PLANNING_DAYS - 1);

                if ($deadline->lessThan($today)) {
                    continue;
                }

                if ($exam === null) {
                    $warnings[] = "Aucun examen futur n'est défini pour {$subject->name}. Les séances seront planifiées sur un horizon de ".self::DEFAULT_PLANNING_DAYS.' jours.';
                }

                $remainingMinutes = array_sum(
                    array_column($chapterWorkloads, 'remaining_minutes')
                );

                $unfinishedChapterCount = count($chapterWorkloads);

                $daysUntilExam = $exam !== null
                    ? max(1, (int) $today->diffInDays($exam->exam_date->startOfDay(), false))
                    : self::DEFAULT_PLANNING_DAYS;

                $difficultyMultiplier = match ($subject->difficulty) {
                    'hard' => 1.6,
                    'easy' => 1.0,
                    default => 1.3,
                };

                $taskDeadline = $exam !== null ? $exam->exam_date : $deadline;

                $taskWeight = $subject->tasks->sum(
                    fn (Task $task): int => $task->due_date !== null
                        && $task->due_date->lessThanOrEqualTo($taskDeadline)
                        ? match ($task->priority->value) {
                            'high' => 3,
                            'medium' => 2,
                            default => 1,
                        }
                    : 0
                );

                $taskMultiplier = 1 + min(0.5, $taskWeight * 0.05);

                $chapterMultiplier = 1 + (
                    $unfinishedChapterCount / max(1, $subject->chapters->count())
                );

                /*
                 * Exam subjects are more urgent than subjects without an
                 * exam. The latter still get planned, but after the former.
                 */
                $urgencyMultiplier = $exam !== null
                    ? 1 + (30 / $daysUntilExam)
                    : 0.75;

                $priorityScore = round(
                    $remainingMinutes
                        * $difficultyMultiplier
                        * $urgencyMultiplier
                        * $chapterMultiplier
                        * $taskMultiplier,
                    2
                );

                $priorities[] = [
                    'subject_id' => $subject->id,
                    'subject' => $subject->name,
                    'exam_date' => $exam !== null
                        ? $exam->exam_date->toDateString()
                        : $deadline->toDateString(),
                    'score' => $priorityScore,
                ];

                foreach ($chapterWorkloads as $chapterWorkload) {
                    $workloads[] = [
                        'subject' => $subject,
                        'chapter' => $chapterWorkload['chapter'],
                        'exam' => $exam,
                        'deadline' => $deadline->copy(),
                        'remaining_minutes' => $chapterWorkload['remaining_minutes'],
                        'initial_minutes' => $chapterWorkload['initial_minutes'],
                        'priority_score' => $priorityScore / $unfinishedChapterCount,
                    ];
                }
            }

            if ($subjects->isEmpty()) {
                $warnings[] = "Ajoutez d'abord des matières et des chapitres avant de générer le planning.";
            } elseif ($workloads === [] && $warnings === []) {
                $warnings[] = 'Aucun chapitre restant à planifier.';
            }

            if ($availabilityByWeekday->isEmpty()) {
                $warnings[] = 'Configurez vos disponibilités hebdomadaires avant de générer le planning.';
            }

            $lastPlanningDate = null;

            foreach ($workloads as $workload) {
                if (
                    $lastPlanningDate === null
                    || $workload['deadline']->greaterThan($lastPlanningDate)
                ) {
                    $lastPlanningDate = $workload['deadline']->copy();
                }
            }

            $upcomingSessions = $user->studySessions()
                ->whereNull('superseded_at')
                ->whereDate('session_date', '>=', $today->toDateString())
                ->whereIn('status', ['planned', 'completed'])
                ->get();

            $reusableSessions = $upcomingSessions
                ->filter(
                    fn (StudySession $session): bool => $session->origin === 'generated'
                        && $session->status === 'planned'
                        && Carbon::parse(
                            $session->session_date->toDateString().' '.$session->start_time
                        )->greaterThan($now)
                )
                ->sortBy([
                    ['session_date', 'asc'],
                    ['start_time', 'asc'],
                    ['id', 'asc'],
                ])
                ->values();

            $reusableSessionIds = $reusableSessions->modelKeys();

            /*
             * Every existing upcoming session that is not going to be reused
             * blocks its slot. This includes manual and completed sessions, as
             * well as postponed sessions that still exist in the planning.
             */
            $blockingSessions = $upcomingSessions
                ->reject(
                    fn (StudySession $session): bool => in_array($session->id, $reusableSessionIds, true)
                )
                ->groupBy(
                    fn (StudySession $session): string => $session->session_date->toDateString()
                );

            $schedule = [];
            $lastGeneratedEndByDate = [];

            if ($lastPlanningDate !== null && $availabilityByWeekday->isNotEmpty()) {
                for (
                    $date = $today->copy();
                    $date->lessThanOrEqualTo($lastPlanningDate);
                    $date->addDay()
                ) {
                    foreach (
                        $availabilityByWeekday->get($date->dayOfWeekIso, collect()) as $availability
                    ) {
                        $windowStart = Carbon::parse(
                            $date->toDateString().' '.$availability->start_time
                        );

                        $windowEnd = Carbon::parse(
                            $date->toDateString().' '.$availability->end_time
                        );

                        if ($windowEnd->lessThanOrEqualTo($windowStart)) {
                            continue;
                        }

                        $cursor = $windowStart->copy();

                        if ($date->isToday() && $cursor->lessThan($now)) {
                            $cursor = $now->copy()->startOfMinute();
                            $remainder = $cursor->minute % 5;

                            if ($cursor->lessThan($now) || $remainder !== 0) {
                                $cursor->addMinutes(5 - $remainder);
                            }
                        }

                        $dateKey = $date->toDateString();

                        if (isset($lastGeneratedEndByDate[$dateKey])) {
                            $nextAvailableTime = $lastGeneratedEndByDate[$dateKey]
                                ->copy()
                                ->addMinutes(self::BREAK_MINUTES);

                            if ($cursor->lessThan($nextAvailableTime)) {
                                $cursor = $nextAvailableTime;
                            }
                        }

                        while (
                            $cursor->copy()
                                ->addMinutes(self::MIN_SESSION_MINUTES)
                                ->lessThanOrEqualTo($windowEnd)
                        ) {
                            $workloadIndex = $this->nextWorkloadIndex($workloads, $date);

                            if ($workloadIndex === null) {
                                break 3;
                            }

                            $workload = $workloads[$workloadIndex];

                            $availableMinutes = max(
                                0,
                                (int) $cursor->diffInMinutes($windowEnd)
                            );

                            $duration = (int) (floor(
                                min(
                                    self::SESSION_MINUTES,
                                    $workload['remaining_minutes'],
                                    $availableMinutes
                                ) / 5
                            ) * 5);

                            if ($duration < self::MIN_SESSION_MINUTES) {
                                break;
                            }

                            $sessionEnd = $cursor->copy()->addMinutes($duration);

                            if ($sessionEnd->greaterThan($windowEnd)) {
                                break;
                            }

                            $conflictEnd = $this->findConflict(
                                $blockingSessions->get($dateKey, collect()),
                                $cursor,
                                $sessionEnd
                            );

                            if ($conflictEnd !== null) {
                                $cursor = $conflictEnd->copy()->addMinutes(self::BREAK_MINUTES);

                                continue;
                            }

                            $schedule[] = [
                                'subject_id' => $workload['subject']->id,
                                'chapter_id' => $workload['chapter']->id,
                                'exam_id' => $workload['exam']?->id,
                                'title' => 'Réviser : '.$workload['chapter']->title,
                                'session_date' => $date->toDateString(),
                                'start_time' => $cursor->format('H:i'),
                                'duration_minutes' => $duration,
                            ];

                            $lastGeneratedEndByDate[$dateKey] = $sessionEnd->copy();

                            $workloads[$workloadIndex]['remaining_minutes'] -= $duration;

                            $cursor = $sessionEnd->copy()->addMinutes(self::BREAK_MINUTES);
                        }
                    }
                }
            }

            $generationId = (string) Str::uuid();
            $reusedCount = 0;

            foreach ($schedule as $index => $sessionData) {
                if ($reusableSessions->has($index)) {
                    $session = $reusableSessions->get($index);

                    $session->update(array_merge($sessionData, [
                        'generation_id' => $generationId,
                        'postponed_at' => null,
                    ]));

                    $reusedCount++;
                } else {
                    $user->studySessions()->create(array_merge($sessionData, [
                        'status' => 'planned',
                        'origin' => 'generated',
                        'generation_id' => $generationId,
                    ]));
                }
            }

            /*
             * Do not supersede existing generated sessions when no new
             * schedule could be created. This protects the user's current
             * planning if availability or workload information is missing.
             */
            if ($schedule !== []) {
                foreach ($reusableSessions->slice(count($schedule)) as $session) {
                    $session->update([
                        'superseded_at' => $now,
                    ]);
                }
            }

            $plannedMinutes = array_sum(
                array_column($schedule, 'duration_minutes')
            );

            foreach ($workloads as $workload) {
                if ($workload['remaining_minutes'] > 0) {
                    $deadlineLabel = $workload['exam'] !== null
                        ? "avant le {$workload['exam']->exam_date->format('d/m/Y')}"
                        : 'dans les '.self::DEFAULT_PLANNING_DAYS.' prochains jours';

                    $warnings[] = "Temps disponible insuffisant pour {$workload['subject']->name} : {$workload['remaining_minutes']} minutes restent à planifier {$deadlineLabel}.";
                }
            }

            if ($schedule === [] && $workloads !== [] && $availabilityByWeekday->isNotEmpty()) {
                $deadline = $lastPlanningDate?->format('d/m/Y');

                $warnings[] = $deadline === null
                    ? "Aucune séance n'a pu être placée dans vos disponibilités. Vérifiez vos jours et heures de disponibilité."
                    : "Aucune séance n'a pu être placée dans vos disponibilités avant le {$deadline}. Vérifiez vos jours et heures de disponibilité ou libérez des créneaux déjà occupés.";
            }

            $generatedCount = max(0, count($schedule) - $reusedCount);

            $message = match (true) {
                $generatedCount > 0 && $reorganize => 'Le planning a été réorganisé. Les séances terminées ont été conservées.',
                $generatedCount > 0 => 'Le planning a été généré à partir de vos examens, chapitres et disponibilités.',
                $reusedCount > 0 => 'Le planning est déjà à jour : aucune nouvelle séance n’a été nécessaire.',
                default => 'Aucune séance n’a été générée.',
            };

            return [
                'message' => $message,
                'generated_count' => $generatedCount,
                'reused_count' => $reusedCount,
                'planned_minutes' => $plannedMinutes,
                'priority_scores' => $priorities,
                'warnings' => array_values(array_unique($warnings)),
            ];
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $workloads
     */
    private function nextWorkloadIndex(array $workloads, Carbon $date): ?int
    {
        $eligibleIndexes = [];

        foreach ($workloads as $index => $workload) {
            if (
                $workload['remaining_minutes'] > 0
                && $workload['deadline']->greaterThanOrEqualTo($date)
            ) {
                $eligibleIndexes[] = $index;
            }
        }

        usort(
            $eligibleIndexes,
            function (int $left, int $right) use ($workloads): int {
                $leftWorkload = $workloads[$left];
                $rightWorkload = $workloads[$right];

                $leftScore = $leftWorkload['priority_score']
                    * (
                        $leftWorkload['remaining_minutes']
                        / $leftWorkload['initial_minutes']
                    );

                $rightScore = $rightWorkload['priority_score']
                    * (
                        $rightWorkload['remaining_minutes']
                        / $rightWorkload['initial_minutes']
                    );

                return ($rightScore <=> $leftScore)
                    ?: ($leftWorkload['deadline'] <=> $rightWorkload['deadline'])
                    ?: ($leftWorkload['chapter']->position <=> $rightWorkload['chapter']->position)
                    ?: ($leftWorkload['chapter']->id <=> $rightWorkload['chapter']->id);
            }
        );

        return $eligibleIndexes[0] ?? null;
    }

    /**
     * @param  Collection<int, StudySession>  $sessions
     */
    private function findConflict(
        Collection $sessions,
        Carbon $start,
        Carbon $end
    ): ?Carbon {
        foreach ($sessions as $session) {
            $sessionStart = Carbon::parse(
                $session->session_date->toDateString().' '.$session->start_time
            );

            $sessionEnd = $sessionStart->copy()
                ->addMinutes($session->duration_minutes);

            $restAdjustedStart = $sessionStart->copy()
                ->subMinutes(self::BREAK_MINUTES);

            $restAdjustedEnd = $sessionEnd->copy()
                ->addMinutes(self::BREAK_MINUTES);

            if (
                $start->lessThan($restAdjustedEnd)
                && $end->greaterThan($restAdjustedStart)
            ) {
                return $restAdjustedEnd;
            }
        }

        return null;
    }
}

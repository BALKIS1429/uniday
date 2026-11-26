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

                if ($exam === null) {
                    if ($subject->chapters->isNotEmpty()) {
                        $warnings[] = "Aucun examen futur n'est défini pour {$subject->name}.";
                    }

                    continue;
                }

                if ($subject->chapters->isEmpty()) {
                    $warnings[] = "Ajoutez des chapitres à {$subject->name} avant de générer des séances.";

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
                        15,
                        (int) (ceil($remainingMinutes / 15) * 15)
                    );

                    $chapterWorkloads[] = [
                        'chapter' => $chapter,
                        'remaining_minutes' => $remainingMinutes,
                        'initial_minutes' => $remainingMinutes,
                    ];
                }

                if ($chapterWorkloads === []) {
                    continue;
                }

                $remainingMinutes = array_sum(
                    array_column($chapterWorkloads, 'remaining_minutes')
                );

                $unfinishedChapterCount = count($chapterWorkloads);

                $daysUntilExam = max(
                    1,
                    $today->diffInDays($exam->exam_date->startOfDay(), false)
                );

                $difficultyMultiplier = match ($subject->difficulty) {
                    'hard' => 1.6,
                    'easy' => 1.0,
                    default => 1.3,
                };

                $taskWeight = $subject->tasks->sum(
                    fn (Task $task): int => $task->due_date->lessThanOrEqualTo($exam->exam_date)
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

                $priorityScore = round(
                    $remainingMinutes
                        * $difficultyMultiplier
                        * (1 + (30 / $daysUntilExam))
                        * $chapterMultiplier
                        * $taskMultiplier,
                    2
                );

                $priorities[] = [
                    'subject_id' => $subject->id,
                    'subject' => $subject->name,
                    'exam_date' => $exam->exam_date->toDateString(),
                    'score' => $priorityScore,
                ];

                foreach ($chapterWorkloads as $chapterWorkload) {
                    $workloads[] = [
                        'subject' => $subject,
                        'chapter' => $chapterWorkload['chapter'],
                        'exam' => $exam,
                        'remaining_minutes' => $chapterWorkload['remaining_minutes'],
                        'initial_minutes' => $chapterWorkload['initial_minutes'],
                        'priority_score' => $priorityScore / $unfinishedChapterCount,
                    ];
                }
            }

            if ($availabilityByWeekday->isEmpty()) {
                $warnings[] = 'Configurez vos disponibilités hebdomadaires avant de générer le planning.';
            }

            $latestExamDate = collect($workloads)
                ->map(fn (array $workload): string => $workload['exam']->exam_date->toDateString())
                ->max();

            $lastPlanningDate = $latestExamDate === null
                ? null
                : Carbon::parse($latestExamDate)->subDay()->startOfDay();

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

            $blockingSessions = $upcomingSessions
                ->filter(
                    fn (StudySession $session): bool => $session->postponed_at === null
                        && ! in_array($session->id, $reusableSessionIds, true)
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
                        $availabilityByWeekday->get($date->dayOfWeekIso, collect())
                        as $availability
                    ) {
                        $windowStart = Carbon::parse(
                            $date->toDateString().' '.$availability->start_time
                        );

                        $windowEnd = Carbon::parse(
                            $date->toDateString().' '.$availability->end_time
                        );

                        $cursor = $windowStart->copy();

                        if ($date->isToday() && $cursor->lessThan($now)) {
                            $cursor = $now->copy()->startOfMinute();
                            $remainder = $cursor->minute % 5;

                            if ($remainder !== 0) {
                                $cursor->addMinutes(5 - $remainder);
                            }

                            if ($cursor->lessThan($now)) {
                                $cursor->addMinutes(5);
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
                                ->addMinutes(15)
                                ->lessThanOrEqualTo($windowEnd)
                        ) {
                            $workloadIndex = $this->nextWorkloadIndex($workloads, $date);

                            if ($workloadIndex === null) {
                                break 3;
                            }

                            $workload = $workloads[$workloadIndex];

                            $availableMinutes = (int) $cursor->diffInMinutes($windowEnd);

                            $duration = (int) (floor(
                                min(
                                    self::SESSION_MINUTES,
                                    $workload['remaining_minutes'],
                                    $availableMinutes
                                ) / 5
                            ) * 5);

                            if ($duration < 15) {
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
                                $cursor = $conflictEnd->addMinutes(self::BREAK_MINUTES);

                                continue;
                            }

                            $schedule[] = [
                                'subject_id' => $workload['subject']->id,
                                'chapter_id' => $workload['chapter']->id,
                                'exam_id' => $workload['exam']->id,
                                'title' => 'Réviser : '.$workload['chapter']->title,
                                'session_date' => $date->toDateString(),
                                'start_time' => $cursor->format('H:i'),
                                'duration_minutes' => $duration,
                            ];

                            $lastGeneratedEndByDate[$dateKey] = $sessionEnd->copy();

                            $workloads[$workloadIndex]['remaining_minutes'] -= $duration;

                            $cursor = $sessionEnd->addMinutes(self::BREAK_MINUTES);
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
                    $warnings[] = "Temps disponible insuffisant pour {$workload['subject']->name} : {$workload['remaining_minutes']} minutes restent à planifier avant le {$workload['exam']->exam_date->format('d/m/Y')}.";
                }
            }

            if ($workloads === [] && $warnings === []) {
                $warnings[] = 'Aucun chapitre restant à planifier pour les examens à venir.';
            }

            return [
                'message' => $reorganize
                    ? 'Le planning a été réorganisé. Les séances terminées ont été conservées.'
                    : 'Le planning a été généré à partir de vos examens, chapitres et disponibilités.',
                'generated_count' => max(0, count($schedule) - $reusedCount),
                'reused_count' => $reusedCount,
                'planned_minutes' => $plannedMinutes,
                'priority_scores' => $priorities,
                'warnings' => array_values(array_unique($warnings)),
            ];
        });
    }

    /**
     * @param array<int, array<string, mixed>> $workloads
     */
    private function nextWorkloadIndex(array $workloads, Carbon $date): ?int
    {
        $eligibleIndexes = [];

        foreach ($workloads as $index => $workload) {
            if (
                $workload['remaining_minutes'] > 0
                && $workload['exam']->exam_date->toDateString() > $date->toDateString()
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
                    ?: ($leftWorkload['exam']->exam_date <=> $rightWorkload['exam']->exam_date)
                    ?: ($leftWorkload['chapter']->position <=> $rightWorkload['chapter']->position)
                    ?: ($leftWorkload['chapter']->id <=> $rightWorkload['chapter']->id);
            }
        );

        return $eligibleIndexes[0] ?? null;
    }

    /**
     * @param Collection<int, StudySession> $sessions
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

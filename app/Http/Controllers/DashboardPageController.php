<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardPageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $subjectCount = $user->subjects()->count();
        $taskCount = $user->tasks()->count();
        $completedTaskCount = $user->tasks()->where('status', 'completed')->count();
        $pendingTaskCount = $user->tasks()
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        $completionPercentage = $taskCount > 0
            ? (int) round(($completedTaskCount / $taskCount) * 100)
            : 0;

        $upcomingTasks = $user->tasks()
            ->with('subject')
            ->whereIn('status', ['pending', 'in_progress'])
            ->whereDate('due_date', '>=', now()->toDateString())
            ->orderBy('due_date')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $recentTasks = $user->tasks()
            ->with('subject')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $upcomingExams = $user->exams()
            ->with('subject:id,name')
            ->whereDate('exam_date', '>=', today()->toDateString())
            ->orderBy('exam_date')
            ->orderBy('exam_time')
            ->orderBy('id')
            ->limit(5)
            ->get();
        $nextExam = $upcomingExams->first();
        $upcomingExamCount = $user->exams()
            ->whereDate('exam_date', '>=', today()->toDateString())
            ->count();
        $completedStudySessionCount = $user->studySessions()
            ->where('status', 'completed')
            ->count();
        $totalStudyMinutes = (int) $user->studySessions()
            ->where('status', 'completed')
            ->sum('duration_minutes');
        $totalStudyHours = $totalStudyMinutes > 0
            ? round($totalStudyMinutes / 60, 1)
            : 0;
        $completedSessionDates = $user->studySessions()
            ->where('status', 'completed')
            ->whereDate('session_date', '<=', today()->toDateString())
            ->orderByDesc('session_date')
            ->get(['session_date'])
            ->map(fn ($session): string => $session->session_date->toDateString())
            ->unique()
            ->values()
            ->all();
        $currentStreak = $this->calculateCurrentStreak($completedSessionDates);
        $upcomingStudySessions = $user->studySessions()
            ->with(['subject:id,name', 'chapter:id,title'])
            ->whereNull('superseded_at')
            ->whereNull('postponed_at')
            ->where('status', 'planned')
            ->whereDate('session_date', '>=', today()->toDateString())
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->limit(4)
            ->get();
        $subjectsWithChapters = $user->subjects()->with('chapters')->get();
        $completedMinutesByChapter = $user->studySessions()
            ->where('status', 'completed')
            ->whereNotNull('chapter_id')
            ->select('chapter_id')
            ->selectRaw('SUM(duration_minutes) as completed_minutes')
            ->groupBy('chapter_id')
            ->pluck('completed_minutes', 'chapter_id');
        $estimatedRevisionMinutes = 0;
        $completedRevisionMinutes = 0;

        foreach ($subjectsWithChapters as $subject) {
            foreach ($subject->chapters as $chapter) {
                $estimatedMinutes = max(15, $chapter->estimated_minutes);
                $sessionProgress = min(
                    100,
                    (int) floor(((int) ($completedMinutesByChapter[$chapter->id] ?? 0)) / $estimatedMinutes * 100)
                );
                $effectiveProgress = max($chapter->progress_percentage, $sessionProgress);
                $estimatedRevisionMinutes += $estimatedMinutes;
                $completedRevisionMinutes += $estimatedMinutes * $effectiveProgress / 100;
            }
        }

        $revisionProgressPercentage = $estimatedRevisionMinutes > 0
            ? (int) round($completedRevisionMinutes / $estimatedRevisionMinutes * 100)
            : 0;

        return view('dashboard', [
            'subjectCount' => $subjectCount,
            'taskCount' => $taskCount,
            'completedTaskCount' => $completedTaskCount,
            'pendingTaskCount' => $pendingTaskCount,
            'completionPercentage' => $completionPercentage,
            'upcomingTasks' => $upcomingTasks,
            'recentTasks' => $recentTasks,
            'upcomingExamCount' => $upcomingExamCount,
            'nextExam' => $nextExam,
            'daysUntilNextExam' => $nextExam
                ? (int) today()->diffInDays($nextExam->exam_date, false)
                : null,
            'completedStudySessionCount' => $completedStudySessionCount,
            'totalStudyHours' => $totalStudyHours,
            'currentStreak' => $currentStreak,
            'upcomingStudySessions' => $upcomingStudySessions,
            'revisionProgressPercentage' => $revisionProgressPercentage,
        ]);
    }

    /**
     * Count consecutive days, ending today or yesterday, with a completed session.
     *
     * @param array<int, string> $completedDates
     */
    private function calculateCurrentStreak(array $completedDates): int
    {
        if ($completedDates === []) {
            return 0;
        }

        $today = today();
        $latest = $completedDates[0];

        if ($latest === $today->toDateString()) {
            $cursor = $today->copy();
        } elseif ($latest === $today->copy()->subDay()->toDateString()) {
            $cursor = $today->copy()->subDay();
        } else {
            return 0;
        }

        $dateSet = array_flip($completedDates);
        $streak = 0;

        while (isset($dateSet[$cursor->toDateString()])) {
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }
}

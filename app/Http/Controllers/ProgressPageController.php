<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProgressPageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $taskCount = $user->tasks()->count();
        $completedTaskCount = $user->tasks()->where('status', 'completed')->count();
        $inProgressTaskCount = $user->tasks()->where('status', 'in_progress')->count();
        $pendingTaskCount = $user->tasks()->where('status', 'pending')->count();
        $remainingTaskCount = $taskCount - $completedTaskCount;
        $globalPercentage = $taskCount > 0
            ? round(($completedTaskCount / $taskCount) * 100, 2)
            : 0;

        $subjectProgress = $user->subjects()
            ->with(['tasks' => fn ($query) => $query->orderBy('due_date')->orderBy('id')])
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($query) => $query->where('status', 'completed'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function ($subject) {
                $subject->percentage = $subject->tasks_count > 0
                    ? round(($subject->completed_tasks_count / $subject->tasks_count) * 100, 2)
                    : 0;

                return $subject;
            });

        $withoutSubjectTasksCount = $user->tasks()->whereNull('subject_id')->count();
        $completedWithoutSubjectTasksCount = $user->tasks()
            ->whereNull('subject_id')
            ->where('status', 'completed')
            ->count();

        if ($withoutSubjectTasksCount > 0) {
            $subjectProgress->push((object) [
                'name' => 'Sans matière',
                'tasks_count' => $withoutSubjectTasksCount,
                'completed_tasks_count' => $completedWithoutSubjectTasksCount,
                'percentage' => round(($completedWithoutSubjectTasksCount / $withoutSubjectTasksCount) * 100, 2),
                'tasks' => $user->tasks()
                    ->whereNull('subject_id')
                    ->orderBy('due_date')
                    ->orderBy('id')
                    ->get(),
            ]);
        }

        $monthStart = today()->startOfMonth();
        $monthStudyMinutes = (int) $user->studySessions()
            ->where('status', 'completed')
            ->whereDate('session_date', '>=', $monthStart->toDateString())
            ->sum('duration_minutes');
        $monthCompletedSessions = $user->studySessions()
            ->where('status', 'completed')
            ->whereDate('session_date', '>=', $monthStart->toDateString())
            ->count();
        $chapterProgress = $user->subjects()
            ->with(['chapters' => fn ($query) => $query->orderBy('position')->orderBy('id')])
            ->orderBy('name')
            ->get()
            ->flatMap(fn ($subject) => $subject->chapters->map(fn ($chapter) => (object) [
                'title' => $chapter->title,
                'subject_name' => $subject->name,
                'percentage' => $chapter->progress_percentage,
            ]))
            ->sortByDesc('percentage')
            ->take(8)
            ->values();

        return view('progress.index', [
            'taskCount' => $taskCount,
            'completedTaskCount' => $completedTaskCount,
            'inProgressTaskCount' => $inProgressTaskCount,
            'pendingTaskCount' => $pendingTaskCount,
            'remainingTaskCount' => $remainingTaskCount,
            'globalPercentage' => $globalPercentage,
            'subjectProgress' => $subjectProgress,
            'monthStudyHours' => round($monthStudyMinutes / 60, 1),
            'monthCompletedSessions' => $monthCompletedSessions,
            'chapterProgress' => $chapterProgress,
        ]);
    }
}

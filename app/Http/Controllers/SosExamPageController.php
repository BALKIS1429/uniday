<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SosExamPageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $urgentTasks = $user->tasks()
            ->with('subject')
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderByRaw("CASE WHEN priority = 'high' THEN 0 WHEN priority = 'medium' THEN 1 ELSE 2 END")
            ->orderBy('due_date')
            ->orderBy('id')
            ->limit(8)
            ->get();

        $highPriorityCount = $user->tasks()
            ->whereIn('status', ['pending', 'in_progress'])
            ->where('priority', 'high')
            ->count();

        $overdueCount = $user->tasks()
            ->whereIn('status', ['pending', 'in_progress'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();

        $subjectCount = $urgentTasks->pluck('subject_id')->filter()->unique()->count();

        return view('sos.index', [
            'urgentTasks' => $urgentTasks,
            'highPriorityCount' => $highPriorityCount,
            'overdueCount' => $overdueCount,
            'subjectCount' => $subjectCount,
        ]);
    }
}

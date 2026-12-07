<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchPageController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $user = $request->user();

        $subjects = $query === '' ? collect() : $user->subjects()
            ->where('name', 'like', '%'.$query.'%')
            ->orderBy('name')
            ->limit(10)
            ->get();
        $tasks = $query === '' ? collect() : $user->tasks()
            ->with('subject:id,name')
            ->where('title', 'like', '%'.$query.'%')
            ->orderBy('due_date')
            ->limit(10)
            ->get();
        $exams = $query === '' ? collect() : $user->exams()
            ->with('subject:id,name')
            ->where(function ($builder) use ($query) {
                $builder->where('exam_type', 'like', '%'.$query.'%')
                    ->orWhere('notes', 'like', '%'.$query.'%');
            })
            ->orderBy('exam_date')
            ->limit(10)
            ->get();
        $chapters = $query === '' ? collect() : Chapter::query()
            ->whereHas('subject', fn ($builder) => $builder->where('user_id', $user->id))
            ->where('title', 'like', '%'.$query.'%')
            ->with('subject:id,name')
            ->orderBy('position')
            ->limit(10)
            ->get();
        $sessions = $query === '' ? collect() : $user->studySessions()
            ->whereNull('superseded_at')
            ->where(function ($builder) use ($query) {
                $builder->where('title', 'like', '%'.$query.'%')
                    ->orWhere('notes', 'like', '%'.$query.'%');
            })
            ->with(['subject:id,name', 'chapter:id,title'])
            ->orderBy('session_date')
            ->limit(10)
            ->get();

        return view('search.index', compact(
            'query',
            'subjects',
            'tasks',
            'exams',
            'chapters',
            'sessions',
        ));
    }
}

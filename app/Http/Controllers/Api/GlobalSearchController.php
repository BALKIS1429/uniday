<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (strlen($query) < 2) {
            return response()->json([
                'data' => [
                    'subjects' => [],
                    'tasks' => [],
                    'exams' => [],
                    'chapters' => [],
                    'sessions' => [],
                ],
            ]);
        }

        $user = $request->user();
        $like = '%'.$query.'%';

        return response()->json([
            'data' => [
                'subjects' => $user->subjects()->where('name', 'like', $like)->limit(5)->get(['id', 'name']),
                'tasks' => $user->tasks()->where('title', 'like', $like)->limit(5)->get(['id', 'title', 'due_date', 'status']),
                'exams' => $user->exams()->where('exam_type', 'like', $like)->limit(5)->get(['id', 'exam_type', 'exam_date']),
                'chapters' => Chapter::query()
                    ->whereHas('subject', fn ($builder) => $builder->where('user_id', $user->id))
                    ->where('title', 'like', $like)
                    ->limit(5)
                    ->get(['id', 'subject_id', 'title']),
                'sessions' => $user->studySessions()
                    ->whereNull('superseded_at')
                    ->where('title', 'like', $like)
                    ->limit(5)
                    ->get(['id', 'title', 'session_date', 'start_time', 'status']),
            ],
        ]);
    }
}

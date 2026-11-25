<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ChallengesPageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $completedTasks = $user->tasks()->where('status', 'completed')->count();
        $highPriorityCompleted = $user->tasks()
            ->where('status', 'completed')
            ->where('priority', 'high')
            ->count();
        $subjectCount = $user->subjects()->count();
        $completedSessions = $user->studySessions()->where('status', 'completed')->count();

        $challenges = [
            ['title' => 'Premier objectif', 'target' => 1, 'progress' => $completedTasks, 'reward' => 'Badge Débutant', 'icon' => '★'],
            ['title' => 'Productivité', 'target' => 5, 'progress' => $completedTasks, 'reward' => 'Badge Productif', 'icon' => '✓'],
            ['title' => 'Priorités maîtrisées', 'target' => 3, 'progress' => $highPriorityCompleted, 'reward' => 'Badge Priorité', 'icon' => '▲'],
            ['title' => 'Organisation complète', 'target' => 3, 'progress' => $subjectCount, 'reward' => 'Badge Organisé', 'icon' => '▤'],
            ['title' => 'Sessions accomplies', 'target' => 4, 'progress' => $completedSessions, 'reward' => 'Badge Focus', 'icon' => '◷'],
        ];

        return view('challenges.index', [
            'challenges' => $challenges,
            'completedChallengeCount' => collect($challenges)
                ->where(fn (array $challenge) => $challenge['progress'] >= $challenge['target'])
                ->count(),
        ]);
    }
}

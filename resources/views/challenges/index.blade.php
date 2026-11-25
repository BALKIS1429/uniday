@extends('layouts.app')

@section('title', 'Challenges | UniDay')

@section('content')
<section class="challenges-page">
    <header class="page-header">
        <div>
            <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Motivation</p>
            <h1 class="page-title">Défis & Récompenses</h1>
            <p class="page-subtitle mt-1">Progressez dans vos études et débloquez vos récompenses.</p>
        </div>
        <div class="bg-primary-light text-primary px-4 py-2 rounded-xl text-sm font-medium">
            <span class="text-2xl font-bold">{{ $completedChallengeCount }}</span> récompenses débloquées
        </div>
    </header>

    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($challenges as $challenge)
            @php
                $percentage = min(100, (int) round(($challenge['progress'] / $challenge['target']) * 100));
                $completed = $challenge['progress'] >= $challenge['target'];
            @endphp
            <article class="card p-6 {{ $completed ? 'ring-2 ring-success' : '' }} animate-in">
                <div class="flex items-start gap-4">
                    <div class="stat-icon bg-{{ $completed ? 'green-50' : 'primary-light' }} {{ $completed ? 'text-success' : 'text-primary' }} shrink-0">
                        <span class="text-3xl" aria-hidden="true">{{ $challenge['icon'] }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-lg font-semibold text-text {{ $completed ? 'line-through' : '' }}">{{ $challenge['title'] }}</h3>
                        <p class="text-sm text-text-secondary mt-1">
                            {{ min($challenge['progress'], $challenge['target']) }} / {{ $challenge['target'] }} objectifs
                        </p>
                        <div class="mt-3 h-2 bg-border rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500 {{ $completed ? 'bg-success' : 'bg-primary' }}" style="width: {{ $percentage }}%"></div>
                        </div>
                        <p class="text-xs text-text-muted mt-1">{{ $percentage }}% complété</p>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-border flex items-center justify-between">
                    <span class="text-sm font-medium {{ $completed ? 'text-success' : 'text-text-secondary' }}">
                        {{ $completed ? '✓ Terminé' : 'En cours' }}
                    </span>
                    <span class="text-lg font-semibold {{ $completed ? 'text-success' : 'text-primary' }}">
                        {{ $challenge['reward'] }}
                    </span>
                </div>
            </article>
        @endforeach
    </div>

    @if (empty($challenges))
        <div class="card animate-in">
            <div class="empty-state h-64">
                <div class="empty-state-icon">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <h2 class="empty-state-title">Aucun défi disponible</h2>
                <p class="empty-state-description">Les défis apparaîtront ici une fois configurés.</p>
            </div>
        </div>
    @endif
</section>
@endsection
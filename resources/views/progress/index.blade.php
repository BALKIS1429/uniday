@extends('layouts.app')

@section('title', 'Progression | UniDay')

@section('content')
<section class="progress-page">
    <header class="page-header">
        <div>
            <p class="eyebrow mb-1">Suivi académique</p>
            <h1 class="page-title">Progression</h1>
            <p class="page-subtitle mt-1">Visualisez votre avancement global et par matière.</p>
        </div>
    </header>

    <!-- Stats Overview -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6 animate-in" aria-label="Résumé académique">
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-success/10 text-success mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="stat-label">Terminées</p>
            <p class="stat-value text-success">{{ $completedTaskCount }}</p>
        </article>
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-primary-light text-primary mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="stat-label">En cours</p>
            <p class="stat-value text-primary">{{ $inProgressTaskCount }}</p>
        </article>
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-warning/10 text-warning mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </div>
            <p class="stat-label">À faire</p>
            <p class="stat-value text-warning">{{ $pendingTaskCount }}</p>
        </article>
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-accent/10 text-accent mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                </svg>
            </div>
            <p class="stat-label">Progression globale</p>
            <p class="stat-value text-accent">{{ $globalPercentage }}%</p>
        </article>
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-primary-light text-primary mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="stat-label">Étude ce mois</p>
            <p class="stat-value text-primary">{{ $monthStudyHours }} h</p>
        </article>
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-success/10 text-success mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="stat-label">Séances ce mois</p>
            <p class="stat-value text-success">{{ $monthCompletedSessions }}</p>
        </article>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <!-- Overall Progress -->
        <section class="card animate-in">
            <div class="card-header">
                <div>
                    <p class="text-xs text-text-muted uppercase tracking-wider mb-1">Global</p>
                    <h2 class="section-title">Avancement des devoirs</h2>
                </div>
            </div>
            <div class="card-body">
                <div class="flex items-center justify-center">
                    <div class="progress-ring" style="width: 160px; height: 160px;">
                        <svg class="w-full h-full" viewBox="0 0 160 160">
                            <circle class="progress-ring-bg" cx="80" cy="80" r="72" fill="none" stroke-width="10" />
                            <circle class="progress-ring-progress" cx="80" cy="80" r="72" fill="none" stroke-width="10" stroke-linecap="round"
                                stroke-dasharray="452.4"
                                stroke-dashoffset="{{ 452.4 - (452.4 * $globalPercentage / 100) }}"
                                style="transition: stroke-dashoffset 1s ease-out;" />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-4xl font-bold text-text">{{ $globalPercentage }}%</span>
                            <span class="text-sm text-text-muted">terminé</span>
                        </div>
                    </div>
                </div>
                <p class="text-center mt-4 text-text-secondary">
                    {{ $completedTaskCount }} tâche{{ $completedTaskCount > 1 ? 's' : '' }} terminée{{ $completedTaskCount > 1 ? 's' : '' }} sur {{ $taskCount }};
                    {{ $remainingTaskCount }} restante{{ $remainingTaskCount > 1 ? 's' : '' }}.
                </p>
            </div>
        </section>

        <!-- Progress by Subject -->
        <section class="card animate-in">
            <div class="card-header">
                <div>
                    <p class="text-xs text-text-muted uppercase tracking-wider mb-1">Par matière</p>
                    <h2 class="section-title">Votre progression</h2>
                </div>
            </div>
            <div class="card-body">
                @if ($subjectProgress->isEmpty())
                    <div class="empty-state h-48">
                        <div class="empty-state-icon">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </div>
                        @if ($taskCount > 0)
                            <p class="empty-state-title">Ajoutez une matière</p>
                            <p class="empty-state-description">Répartissez vos tâches entre les matières pour suivre la progression par module.</p>
                        @else
                            <p class="empty-state-title">Aucune donnée</p>
                            <p class="empty-state-description">Ajoutez une matière et des devoirs pour voir votre progression.</p>
                        @endif
                    </div>
                @else
                    <div class="space-y-6">
                        @foreach ($subjectProgress as $subject)
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center gap-3">
                                        <span class="text-lg" style="color: {{ $subject->color ?? '#6366f1' }}">●</span>
                                        <strong class="text-text">{{ $subject->name }}</strong>
                                    </div>
                                    <span class="text-sm font-semibold text-text">{{ $subject->percentage }}%</span>
                                </div>
                                <div class="h-2 bg-border rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-500" style="width: {{ $subject->percentage }}%; background-color: {{ $subject->color ?? '#6366f1' }}"></div>
                                </div>
                                <p class="text-xs text-text-muted mt-1">{{ $subject->completed_tasks_count }} / {{ $subject->tasks_count }} terminées</p>

                                @if (!empty($subject->tasks))
                                    <div class="mt-3 space-y-2 border-t border-border pt-3">
                                        @foreach ($subject->tasks as $task)
                                            <div class="flex items-center justify-between text-sm">
                                                <div class="flex items-center gap-2">
                                                    <span class="w-2 h-2 rounded-full {{ match ($task->status->value) {
                                                        'completed' => 'bg-success',
                                                        'in_progress' => 'bg-primary',
                                                        default => 'bg-warning',
                                                    } }}"></span>
                                                    <span class="text-text">{{ $task->title }}</span>
                                                </div>
                                                <span class="badge badge-{{ match ($task->status->value) {
                                                    'completed' => 'success',
                                                    'in_progress' => 'primary',
                                                    default => 'warning',
                                                } }}">
                                                    {{ match ($task->status->value) {
                                                        'pending' => 'À faire',
                                                        'in_progress' => 'En cours',
                                                        'completed' => 'Terminée',
                                                    } }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>

    <section class="card mt-6 animate-in">
        <div class="card-header">
            <div>
                <p class="text-xs text-text-muted uppercase tracking-wider mb-1">Révisions</p>
                <h2 class="section-title">Progression des chapitres</h2>
            </div>
        </div>
        <div class="card-body">
            @if ($chapterProgress->isEmpty())
                <div class="empty-state h-40">
                    <p class="empty-state-title">Aucun chapitre suivi</p>
                    <p class="empty-state-description">Ajoutez des chapitres à vos matières pour suivre leur progression.</p>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($chapterProgress as $chapter)
                        <article class="rounded-2xl border border-border p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-text">{{ $chapter->title }}</p>
                                    <p class="mt-1 text-xs text-text-muted">{{ $chapter->subject_name }}</p>
                                </div>
                                <strong class="text-sm text-primary">{{ $chapter->percentage }}%</strong>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-surface-strong">
                                <div class="h-full rounded-full bg-primary transition-all" style="width: {{ $chapter->percentage }}%"></div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</section>
@endsection
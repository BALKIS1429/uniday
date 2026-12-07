@extends('layouts.app')

@section('title', 'Tableau de bord | UniDay')

@section('content')
    <div class="space-y-6">
        {{-- Hero -----------------------------------------------------------------}}
        <section class="relative overflow-hidden rounded-3xl bg-sidebar px-6 py-8 text-white shadow-elevated sm:px-8 sm:py-10">
            <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-primary/40 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-32 left-1/3 h-64 w-64 rounded-full bg-accent/20 blur-3xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute right-10 top-1/2 hidden h-40 w-40 rounded-full border border-white/10 lg:block" aria-hidden="true"></div>

            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.16em] text-white/80 ring-1 ring-inset ring-white/15">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        Tableau de bord
                    </span>
                    <h1 class="mt-4 text-3xl font-bold tracking-tight text-white sm:text-4xl">
                        Bonjour, {{ auth()->user()->name }} 👋
                    </h1>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-300 sm:text-base">
                        Voici un aperçu de votre progression. Un petit pas aujourd'hui, une grande différence demain.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-inset ring-white/15">
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-white/60">Série actuelle</p>
                        <p class="mt-1 text-2xl font-bold text-white">{{ $currentStreak ?? 0 }} <span class="text-sm font-medium text-white/60">jours</span></p>
                    </div>
                    <a href="{{ route('tasks.page') }}" class="btn-primary btn-lg">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Ajouter un devoir
                    </a>
                </div>
            </div>
        </section>

        {{-- Stats ----------------------------------------------------------------}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Résumé de votre progression">
            <article class="stat-card animate-in stagger-1">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="stat-label">Matières</p>
                        <p class="stat-value">{{ $subjectCount }}</p>
                        <p class="mt-1 text-xs text-text-muted">Cours suivis</p>
                    </div>
                    <div class="stat-icon bg-primary-light text-primary">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                </div>
            </article>

            <article class="stat-card animate-in stagger-2">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="stat-label">À faire</p>
                        <p class="stat-value text-warning">{{ $pendingTaskCount }}</p>
                        <p class="mt-1 text-xs text-text-muted">Devoirs en attente</p>
                    </div>
                    <div class="stat-icon bg-amber-50 text-warning">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </div>
                </div>
            </article>

            <article class="stat-card animate-in stagger-3">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="stat-label">Terminées</p>
                        <p class="stat-value text-success">{{ $completedTaskCount }}</p>
                        <p class="mt-1 text-xs text-text-muted">Devoirs validés</p>
                    </div>
                    <div class="stat-icon bg-emerald-50 text-success">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
            </article>

            <article class="stat-card animate-in stagger-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="stat-label">Progression</p>
                        <p class="stat-value">{{ $completionPercentage }}%</p>
                        <div class="mt-3 h-1.5 w-24 overflow-hidden rounded-full bg-surface-strong">
                            <div class="h-full rounded-full bg-primary" style="width: {{ $completionPercentage }}%"></div>
                        </div>
                    </div>
                    <div class="stat-icon bg-cyan-50 text-accent">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                        </svg>
                    </div>
                </div>
            </article>
        </div>

        @if ($academicAlerts->isNotEmpty())
            <section class="grid gap-3 md:grid-cols-3" aria-label="Alertes académiques">
                @foreach ($academicAlerts as $alert)
                    <article class="flex items-start gap-3 rounded-2xl border border-border bg-surface p-4 shadow-card">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $alert['type'] === 'overdue' ? 'bg-red-50 text-danger' : ($alert['type'] === 'exam' ? 'bg-amber-50 text-warning' : 'bg-primary-light text-primary') }}">
                            @if ($alert['type'] === 'overdue')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                            @elseif ($alert['type'] === 'exam')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            @else
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @endif
                        </span>
                        <div class="min-w-0">
                            <h2 class="font-semibold text-text">{{ $alert['title'] }}</h2>
                            <p class="mt-1 text-xs leading-relaxed text-text-muted">{{ $alert['description'] }}</p>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif

        @if ($todayTasks->isNotEmpty())
            <section class="card">
                <div class="card-header">
                    <div>
                        <p class="eyebrow">Aujourd’hui</p>
                        <h2 class="section-title mt-1">Devoirs du jour</h2>
                    </div>
                </div>
                <div class="divide-y divide-border">
                    @foreach ($todayTasks as $task)
                        <div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-6">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-text">{{ $task->title }}</p>
                                <p class="mt-1 text-xs text-text-muted">{{ $task->subject?->name ?? 'Sans matière' }}</p>
                            </div>
                            <span class="badge badge-{{ $task->priority->value === 'high' ? 'danger' : ($task->priority->value === 'medium' ? 'warning' : 'neutral') }}">
                                {{ $task->priority->value === 'high' ? 'Priorité haute' : ($task->priority->value === 'medium' ? 'Priorité moyenne' : 'Priorité basse') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Main content ---------------------------------------------------------}}
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                {{-- Upcoming tasks --}}
                <section class="card animate-in stagger-1">
                    <div class="card-header">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <p class="eyebrow">À venir</p>
                                <h2 class="section-title mt-1">Prochains devoirs</h2>
                            </div>
                            <a href="{{ route('tasks.page') }}" class="text-sm font-semibold text-primary transition-colors hover:text-primary-dark">Voir tout →</a>
                        </div>
                    </div>
                    <div class="p-0">
                        @if ($upcomingTasks->isEmpty())
                            <div class="empty-state min-h-48">
                                <div class="empty-state-icon">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                </div>
                                <p class="empty-state-title">Aucun devoir à venir</p>
                                <p class="empty-state-description">Profitez-en pour avancer sur vos révisions !</p>
                                <a href="{{ route('tasks.page') }}" class="btn-primary btn-sm mt-4">Créer un devoir</a>
                            </div>
                        @else
                            <div class="divide-y divide-border">
                                @foreach ($upcomingTasks as $task)
                                    <div class="flex flex-col gap-3 px-5 py-4 transition-colors hover:bg-surface-hover sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                        <div class="min-w-0 flex-1">
                                            <h3 class="truncate font-semibold text-text">{{ $task->title }}</h3>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                @if ($task->subject)
                                                    <span class="badge badge-primary">{{ $task->subject->name }}</span>
                                                @else
                                                    <span class="badge badge-neutral">Sans matière</span>
                                                @endif
                                                <time class="text-xs text-text-muted" datetime="{{ $task->due_date->toDateString() }}">
                                                    {{ $task->due_date->locale('fr')->isoFormat('DD MMM YYYY') }}
                                                </time>
                                                @if ($task->due_date->isPast())
                                                    <span class="badge badge-danger">En retard</span>
                                                @elseif ($task->due_date->isToday())
                                                    <span class="badge badge-warning">Aujourd'hui</span>
                                                @elseif ($task->due_date->diffInDays(now()) <= 3)
                                                    <span class="badge badge-success">Bientôt</span>
                                                @endif
                                            </div>
                                        </div>
                                        <a href="{{ route('tasks.page') }}#task-{{ $task->id }}" class="btn-outline-primary btn-sm w-fit">Ouvrir</a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

                <div class="grid gap-6 lg:grid-cols-2">
                    {{-- Exams --}}
                    <section class="card animate-in stagger-2">
                        <div class="card-header">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <p class="eyebrow">Examens</p>
                                    <h2 class="section-title mt-1">Prochaines échéances</h2>
                                </div>
                                <a href="{{ route('sos.page') }}" class="text-sm font-semibold text-primary hover:text-primary-dark">Gérer</a>
                            </div>
                        </div>
                        <div class="p-0">
                            <div class="flex items-center justify-between px-5 py-4 sm:px-6">
                                <span class="text-sm text-text-secondary">Examens à venir</span>
                                <strong class="text-2xl font-bold text-text">{{ $upcomingExamCount }}</strong>
                            </div>
                            @if ($nextExam)
                                <div class="border-t border-border bg-surface-hover px-5 py-4 sm:px-6">
                                    <h3 class="font-semibold text-text">{{ $nextExam->subject?->name ?? 'Matière' }} · {{ $nextExam->exam_type }}</h3>
                                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-text-secondary">
                                        <time datetime="{{ $nextExam->exam_date->toDateString() }}">
                                            {{ $nextExam->exam_date->locale('fr')->isoFormat('DD MMM YYYY') }}
                                        </time>
                                        <span class="badge badge-primary">
                                            {{ $daysUntilNextExam === 0 ? 'Aujourd\'hui' : ($daysUntilNextExam === 1 ? 'Demain' : $daysUntilNextExam.' jours restants') }}
                                        </span>
                                    </div>
                                </div>
                            @else
                                <div class="empty-state min-h-32 border-t border-border">
                                    <div class="empty-state-icon h-11 w-11">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                    </div>
                                    <p class="empty-state-title text-base">Aucun examen prévu</p>
                                    <p class="empty-state-description">Ajoutez vos prochains examens pour être préparé.</p>
                                </div>
                            @endif
                        </div>
                    </section>

                    {{-- Study sessions --}}
                    <section class="card animate-in stagger-3">
                        <div class="card-header">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <p class="eyebrow">Planning</p>
                                    <h2 class="section-title mt-1">Prochaines séances</h2>
                                </div>
                                <a href="{{ route('planner.page') }}" class="text-sm font-semibold text-primary hover:text-primary-dark">Tout voir</a>
                            </div>
                        </div>
                        <div class="p-0">
                            @if ($upcomingStudySessions->isEmpty())
                                <div class="empty-state min-h-48">
                                    <div class="empty-state-icon">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <p class="empty-state-title">Aucune séance planifiée</p>
                                    <p class="empty-state-description">Organisez vos révisions dans le planning.</p>
                                    <a href="{{ route('planner.page') }}" class="btn-primary btn-sm mt-4">Planifier</a>
                                </div>
                            @else
                                <div class="divide-y divide-border">
                                    @foreach ($upcomingStudySessions as $session)
                                        <div class="px-5 py-4 transition-colors hover:bg-surface-hover sm:px-6">
                                            <h3 class="truncate font-semibold text-text">{{ $session->title }}</h3>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                @if ($session->subject)
                                                    <span class="badge badge-primary">{{ $session->subject->name }}</span>
                                                @endif
                                                @if ($session->chapter)
                                                    <span class="badge badge-neutral">{{ $session->chapter->title }}</span>
                                                @endif
                                                <time class="text-xs text-text-muted" datetime="{{ $session->session_date->toDateString() }}">
                                                    {{ $session->session_date->locale('fr')->isoFormat('DD MMM') }} · {{ substr($session->start_time, 0, 5) }}
                                                </time>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    {{-- Progress --}}
                    <section class="card animate-in stagger-4">
                        <div class="card-header">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <p class="eyebrow">Progression</p>
                                    <h2 class="section-title mt-1">Votre avancée globale</h2>
                                </div>
                                <a href="{{ route('progress.page') }}" class="text-sm font-semibold text-primary hover:text-primary-dark">Détails</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="flex items-center justify-center">
                                <div class="progress-ring" style="width: 140px; height: 140px;">
                                    <svg class="h-full w-full -rotate-90" viewBox="0 0 120 120">
                                        <circle class="progress-ring-bg" cx="60" cy="60" r="54" fill="none" stroke-width="8" />
                                        <circle class="progress-ring-progress" cx="60" cy="60" r="54" fill="none" stroke-width="8" stroke-linecap="round"
                                            stroke-dasharray="339.3"
                                            stroke-dashoffset="{{ 339.3 - (339.3 * $completionPercentage / 100) }}" />
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                                        <span class="text-3xl font-bold text-text">{{ $completionPercentage }}%</span>
                                        <span class="text-xs font-medium text-text-muted">terminé</span>
                                    </div>
                                </div>
                            </div>
                            <p class="mt-5 text-center text-sm text-text-secondary">
                                {{ $completedTaskCount }} tâche{{ $completedTaskCount > 1 ? 's' : '' }} terminée{{ $completedTaskCount > 1 ? 's' : '' }} sur {{ $taskCount }}.
                            </p>

                            <div class="mt-6 border-t border-border pt-5">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="text-sm font-medium text-text-secondary">Progression révisions</span>
                                    <span class="text-sm font-bold text-text">{{ $revisionProgressPercentage }}%</span>
                                </div>
                                <div class="progress-track">
                                    <span style="width: {{ $revisionProgressPercentage }}%"></span>
                                </div>
                                <p class="mt-2 text-xs text-text-muted">Calculée à partir des chapitres et des séances terminées.</p>
                            </div>
                        </div>
                    </section>

                    {{-- Recent tasks --}}
                    <section class="card animate-in stagger-5">
                        <div class="card-header">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <p class="eyebrow">Activité</p>
                                    <h2 class="section-title mt-1">Derniers devoirs</h2>
                                </div>
                                <a href="{{ route('tasks.page') }}" class="text-sm font-semibold text-primary hover:text-primary-dark">Gérer</a>
                            </div>
                        </div>
                        <div class="p-0">
                            @if ($recentTasks->isEmpty())
                                <div class="empty-state min-h-48">
                                    <div class="empty-state-icon">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                    </div>
                                    <p class="empty-state-title">Aucun devoir récent</p>
                                    <p class="empty-state-description">Commencez par ajouter votre premier devoir.</p>
                                    <a href="{{ route('tasks.page') }}" class="btn-primary btn-sm mt-4">Ajouter un devoir</a>
                                </div>
                            @else
                                <div class="divide-y divide-border">
                                    @foreach ($recentTasks as $task)
                                        <div class="px-5 py-4 transition-colors hover:bg-surface-hover sm:px-6">
                                            <h3 class="truncate font-semibold text-text">{{ $task->title }}</h3>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                @if ($task->subject)
                                                    <span class="badge badge-primary">{{ $task->subject->name }}</span>
                                                @else
                                                    <span class="badge badge-neutral">Sans matière</span>
                                                @endif
                                                @php
                                                    $statusColors = [
                                                        'pending' => 'badge-warning',
                                                        'in_progress' => 'badge-primary',
                                                        'completed' => 'badge-success',
                                                    ];
                                                    $statusLabels = [
                                                        'pending' => 'À faire',
                                                        'in_progress' => 'En cours',
                                                        'completed' => 'Terminé',
                                                    ];
                                                @endphp
                                                <span class="badge {{ $statusColors[$task->status->value] ?? 'badge-neutral' }}">
                                                    {{ $statusLabels[$task->status->value] ?? $task->status->value }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>
                </div>
            </div>

            {{-- Right column ---------------------------------------------------}}
            <div class="space-y-6">
                <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-primary to-indigo-700 p-6 text-white shadow-glow" data-weather-panel>
                    <div class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
                    <div class="relative flex items-start justify-between">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-white/60">Météo</p>
                            <h2 class="mt-1 text-xl font-bold" id="weatherCity">Tunis</h2>
                        </div>
                        <span id="weatherIcon" class="text-5xl" aria-hidden="true">☀️</span>
                    </div>
                    <p id="weatherTemperature" class="mt-4 text-4xl font-bold">Chargement…</p>
                    <p id="weatherDescription" class="mt-1 text-sm text-white/70">Mise à jour météo</p>
                </section>

                <section class="card animate-in stagger-2">
                    <div class="card-header">
                        <div>
                            <p class="eyebrow">Raccourcis</p>
                            <h2 class="section-title mt-1">Actions rapides</h2>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 p-4">
                        <a href="{{ route('subjects.page') }}" class="group flex flex-col items-center gap-2 rounded-2xl border border-border bg-surface p-4 text-center transition-all hover:-translate-y-0.5 hover:border-primary/30 hover:bg-primary-light">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-light text-primary transition-colors group-hover:bg-primary group-hover:text-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                            </span>
                            <span class="text-xs font-semibold text-text-secondary group-hover:text-primary">Matière</span>
                        </a>
                        <a href="{{ route('tasks.page') }}" class="group flex flex-col items-center gap-2 rounded-2xl border border-border bg-surface p-4 text-center transition-all hover:-translate-y-0.5 hover:border-primary/30 hover:bg-primary-light">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-warning transition-colors group-hover:bg-warning group-hover:text-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                            </span>
                            <span class="text-xs font-semibold text-text-secondary group-hover:text-primary">Devoir</span>
                        </a>
                        <a href="{{ route('planner.page') }}" class="group flex flex-col items-center gap-2 rounded-2xl border border-border bg-surface p-4 text-center transition-all hover:-translate-y-0.5 hover:border-primary/30 hover:bg-primary-light">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-50 text-accent transition-colors group-hover:bg-accent group-hover:text-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <span class="text-xs font-semibold text-text-secondary group-hover:text-primary">Séance</span>
                        </a>
                        <a href="{{ route('sos.page') }}" class="group flex flex-col items-center gap-2 rounded-2xl border border-border bg-surface p-4 text-center transition-all hover:-translate-y-0.5 hover:border-red-200 hover:bg-red-50">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-danger transition-colors group-hover:bg-danger group-hover:text-white">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </span>
                            <span class="text-xs font-semibold text-text-secondary group-hover:text-danger">Examen</span>
                        </a>
                    </div>
                </section>

                <section class="card animate-in stagger-3">
                    <div class="card-header">
                        <div>
                            <p class="eyebrow">Cette semaine</p>
                            <h2 class="section-title mt-1">Activité</h2>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between rounded-xl bg-surface-hover px-4 py-3">
                                <span class="text-sm text-text-secondary">Séances terminées</span>
                                <strong class="text-sm font-bold text-text">{{ $completedStudySessionCount }}</strong>
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-surface-hover px-4 py-3">
                                <span class="text-sm text-text-secondary">Heures d'étude</span>
                                <strong class="text-sm font-bold text-text">{{ $totalStudyHours ?? 0 }} h</strong>
                            </div>
                            <div class="flex items-center justify-between rounded-xl bg-primary-light px-4 py-3">
                                <span class="text-sm font-medium text-primary">Série actuelle</span>
                                <strong class="text-sm font-bold text-primary">{{ $currentStreak ?? 0 }} jours</strong>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="relative overflow-hidden rounded-2xl border border-primary/15 bg-primary-light p-6">
                    <div class="pointer-events-none absolute -bottom-8 -right-8 h-28 w-28 rounded-full bg-primary/10 blur-2xl" aria-hidden="true"></div>
                    <p class="eyebrow">Conseil</p>
                    <h2 class="mt-1 text-lg font-bold text-text">Concentrez-vous 25 minutes</h2>
                    <p class="mt-1 text-sm text-text-secondary">Le mode Focus vous aide à travailler par cycles courts et efficaces.</p>
                    <a href="{{ route('focus.page') }}" class="btn-primary btn-sm mt-4">Lancer le Focus Mode</a>
                </section>
            </div>
        </div>
    </div>
@endsection

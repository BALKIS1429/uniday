@extends('layouts.app')

@section('title', 'Focus Mode | UniDay')

@section('content')
<section class="focus-page" data-focus-timer>
    <header class="page-header">
        <div>
            <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Concentration</p>
            <h1 class="page-title">Focus Mode</h1>
            <p class="page-subtitle mt-1">Travaillez par cycles courts puis accordez-vous une pause.</p>
        </div>
    </header>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Timer Panel -->
        <div class="lg:col-span-2">
            <section class="card animate-in">
                <div class="card-body">
                    <!-- Mode Tabs -->
                    <div class="focus-mode-tabs mb-6" aria-label="Modes du minuteur" role="tablist">
                        <button type="button" role="tab" class="active" data-focus-mode="focus" aria-selected="true">Concentration</button>
                        <button type="button" role="tab" data-focus-mode="break" aria-selected="false">Pause courte</button>
                        <button type="button" role="tab" data-focus-mode="long" aria-selected="false">Pause longue</button>
                    </div>

                    <!-- Timer Ring -->
                    <div class="flex items-center justify-center mb-6">
                        <div class="focus-ring relative" id="focusRing" style="width: 240px; height: 240px;" aria-live="polite">
                            <svg class="w-full h-full transform -rotate-90" viewBox="0 0 240 240">
                                <circle class="progress-ring-bg" cx="120" cy="120" r="108" fill="none" stroke-width="12" />
                                <circle class="progress-ring-progress" cx="120" cy="120" r="108" fill="none" stroke-width="12" stroke-linecap="round"
                                    stroke-dasharray="678.6"
                                    stroke-dashoffset="0"
                                    style="transition: stroke-dashoffset 1s linear;" />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span id="focusModeLabel" class="text-sm font-medium text-text-muted mb-1">Concentration</span>
                                <strong id="focusTime" class="text-5xl font-mono font-bold text-text">25:00</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="focus-actions flex items-center justify-center gap-3">
                        <button class="btn-primary btn-lg" type="button" id="startFocusButton">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Démarrer
                        </button>
                        <button class="btn-outline btn-lg" type="button" id="pauseFocusButton" disabled>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Pause
                        </button>
                        <button class="btn-outline btn-lg" type="button" id="resetFocusButton">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Réinitialiser
                        </button>
                    </div>

                    <!-- Session Info -->
                    <div class="mt-6 p-4 bg-surface-hover rounded-xl">
                        <div class="flex flex-wrap items-center justify-center gap-4 text-sm text-text-secondary">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Cycle <strong id="focusCycleCount">1</strong> / 4</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span><strong id="focusCompletedCount">0</strong> sessions terminées</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Guide Panel -->
        <aside>
            <section class="card animate-in">
                <div class="card-header">
                    <p class="text-xs text-text-muted uppercase tracking-wider mb-1">Conseil du moment</p>
                    <h2 class="section-title">Préparez votre session</h2>
                </div>
                <div class="card-body">
                    <ul class="space-y-3" role="list">
                        <li class="flex gap-3">
                            <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-primary-light text-primary flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-text">Choisissez une seule matière</p>
                                <p class="text-sm text-text-muted">Concentrez-vous sur un seul sujet par session pour maximiser votre efficacité.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-primary-light text-primary flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-text">Éloignez les distractions</p>
                                <p class="text-sm text-text-muted">Activez le mode "Ne pas déranger" et fermez les onglets inutiles.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-primary-light text-primary flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-text">Notez l'objectif suivant</p>
                                <p class="text-sm text-text-muted">Avant de commencer, écrivez ce que vous voulez accomplir dans cette session.</p>
                            </div>
                        </li>
                    </ul>

                    <!-- Quick Stats -->
                    <div class="mt-6 pt-6 border-t border-border">
                        <h3 class="text-sm font-semibold text-text mb-3">Vos stats</h3>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3 bg-surface-hover rounded-xl text-center">
                                <p class="text-2xl font-bold text-primary" id="totalFocusTime">0h</p>
                                <p class="text-xs text-text-muted">Temps total</p>
                            </div>
                            <div class="p-3 bg-surface-hover rounded-xl text-center">
                                <p class="text-2xl font-bold text-success" id="totalSessions">0</p>
                                <p class="text-xs text-text-muted">Sessions</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </aside>
    </div>
</section>
@endsection
@extends('layouts.app')

@section('title', 'SOS Exam | UniDay')

@section('content')
<section
    class="sos-page"
    data-exam-manager
    data-api-url="{{ url('/api/exams') }}"
    data-subjects-api-url="{{ url('/api/subjects') }}"
    data-login-url="{{ route('login') }}"
>
    <header class="page-header">
        <div>
            <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Préparation urgente</p>
            <h1 class="page-title">SOS Exam</h1>
            <p class="page-subtitle mt-1">Priorisez vos révisions à partir de vos examens et devoirs les plus importants.</p>
        </div>
        <a href="{{ route('tasks.page') }}" class="btn-primary btn-sm">Gérer les devoirs</a>
    </header>

    <!-- Stats -->
    <div class="grid grid-cols-3 gap-4 mb-6 animate-in" aria-label="Résumé des révisions urgentes">
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-red-50 text-danger mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <p class="stat-label">Priorité haute</p>
            <p class="stat-value text-danger">{{ $highPriorityCount }}</p>
        </article>
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-yellow-50 text-warning mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <p class="stat-label">Échéances dépassées</p>
            <p class="stat-value text-warning">{{ $overdueCount }}</p>
        </article>
        <article class="stat-card p-4 text-center">
            <div class="stat-icon bg-primary-light text-primary mx-auto mb-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
            <p class="stat-label">Matières concernées</p>
            <p class="stat-value">{{ $subjectCount }}</p>
        </article>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Upcoming Exams Panel -->
        <section class="card animate-in lg:col-span-2">
            <div class="card-header">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                    <div>
                        <p class="text-xs text-text-muted uppercase tracking-wider">Examens</p>
                        <h2 class="section-title">Examens à venir</h2>
                    </div>
                    <button type="button" id="addExamButton" class="btn-primary btn-sm">Ajouter un examen</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div id="examsFeedback" class="p-4 hidden" role="status" aria-live="polite"></div>

                <div id="examsLoading" class="flex items-center justify-center py-8 text-text-muted" role="status">
                    <svg class="animate-spin h-5 w-5 text-primary mr-2" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                    </svg>
                    Chargement des examens…
                </div>

                <div id="examsList" class="divide-y divide-border" hidden></div>

                <div id="examsEmpty" class="empty-state h-48" hidden>
                    <div class="empty-state-icon">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="empty-state-title">Aucun examen à venir</h3>
                    <p class="empty-state-description">Ajoutez les dates de vos examens pour permettre au planning de calculer les priorités.</p>
                </div>
            </div>
        </section>

        <!-- Urgent Tasks Panel -->
        <section class="card animate-in">
            <div class="card-header">
                <div>
                    <p class="text-xs text-text-muted uppercase tracking-wider mb-1">Action immédiate</p>
                    <h2 class="section-title">Révisions prioritaires</h2>
                </div>
            </div>
            <div class="card-body p-0">
                @if ($urgentTasks->isEmpty())
                    <div class="empty-state h-48">
                        <div class="empty-state-icon">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h2 class="empty-state-title">Vous êtes prêt</h2>
                        <p class="empty-state-description">Aucune révision urgente n'est actuellement requise.</p>
                    </div>
                @else
                    <div class="divide-y divide-border">
                        @foreach ($urgentTasks as $task)
                            <div class="p-4 hover:bg-surface-hover transition-colors">
                                <div class="flex items-start gap-3">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="badge badge-primary">{{ $task->subject?->name ?? 'Sans matière' }}</span>
                                        </div>
                                        <h3 class="font-medium text-text mt-1 truncate">{{ $task->title }}</h3>
                                        <div class="flex items-center gap-3 mt-2 text-sm text-text-secondary">
                                            <time datetime="{{ $task->due_date->toDateString() }}">
                                                {{ $task->due_date->locale('fr')->isoFormat('DD MMM YYYY') }}
                                            </time>
                                            <span class="badge badge-{{ $task->priority->value === 'high' ? 'danger' : ($task->priority->value === 'medium' ? 'warning' : 'success') }}">
                                                {{ match ($task->priority->value) {
                                                    'high' => 'Élevée',
                                                    'medium' => 'Moyenne',
                                                    'low' => 'Faible',
                                                } }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>

    <!-- SOS Plan -->
    <div class="card animate-in mt-6">
        <div class="card-body">
            <p class="text-xs font-medium text-primary uppercase tracking-wider mb-1">Plan SOS</p>
            <h2 class="section-title mb-4">Organisez votre révision</h2>
            <ol class="space-y-4">
                <li class="flex gap-3">
                    <span class="flex-shrink-0 w-8 h-8 rounded-full bg-primary-light text-primary flex items-center justify-center font-bold text-sm">1</span>
                    <div>
                        <strong class="text-text">Triez vos priorités</strong>
                        <p class="text-text-secondary text-sm mt-0.5">Commencez par les tâches à priorité élevée et les examens les plus proches.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="flex-shrink-0 w-8 h-8 rounded-full bg-primary-light text-primary flex items-center justify-center font-bold text-sm">2</span>
                    <div>
                        <strong class="text-text">Programmez vos séances</strong>
                        <p class="text-text-secondary text-sm mt-0.5">Réservez les créneaux dans le Planning selon vos disponibilités.</p>
                    </div>
                </li>
                <li class="flex gap-3">
                    <span class="flex-shrink-0 w-8 h-8 rounded-full bg-primary-light text-primary flex items-center justify-center font-bold text-sm">3</span>
                    <div>
                        <strong class="text-text">Suivez l'avancement</strong>
                        <p class="text-text-secondary text-sm mt-0.5">Marquez les devoirs terminés et ajustez votre planning si nécessaire.</p>
                    </div>
                </li>
            </ol>
            <a href="{{ route('planner.page') }}" class="btn-primary w-full sm:w-auto mt-6">Ouvrir le planning</a>
        </div>
    </div>

    <!-- Exam Modal -->
    <div id="examModal" class="modal-overlay hidden" tabindex="-1" aria-labelledby="examModalTitle" aria-hidden="true" role="dialog">
        <div class="modal-content">
            <form id="examForm" novalidate>
                <div class="modal-header">
                    <div>
                        <p class="text-sm font-medium text-primary uppercase tracking-wider">Échéances académiques</p>
                        <h2 class="modal-title text-lg font-semibold text-text" id="examModalTitle">Ajouter un examen</h2>
                    </div>
                    <button type="button" class="btn-ghost btn-icon p-2" data-bs-dismiss="modal" aria-label="Fermer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="modal-body space-y-5">
                    <input type="hidden" id="examId">
                    <div>
                        <label class="label" for="examSubject">Matière <span aria-hidden="true">*</span></label>
                        <select class="input" id="examSubject" name="subject_id" required></select>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label" for="examDate">Date <span aria-hidden="true">*</span></label>
                            <input class="input" id="examDate" name="exam_date" type="date" required>
                        </div>
                        <div>
                            <label class="label" for="examTime">Heure <span class="text-text-muted">(facultative)</span></label>
                            <input class="input" id="examTime" name="exam_time" type="time">
                        </div>
                    </div>
                    <div>
                        <label class="label" for="examType">Type d'examen <span aria-hidden="true">*</span></label>
                        <input class="input" id="examType" name="exam_type" maxlength="80" placeholder="Ex. Examen final" required>
                    </div>
                    <div>
                        <label class="label" for="examNotes">Notes <span class="text-text-muted">(facultatives)</span></label>
                        <textarea class="input min-h-[80px] resize-y" id="examNotes" name="notes" rows="2" maxlength="2000"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" id="saveExamButton" class="btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('examModal');
    const addBtn = document.getElementById('addExamButton');
    const closeBtns = modal?.querySelectorAll('[data-bs-dismiss="modal"]');
    const form = document.getElementById('examForm');

    function openModal() {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        document.getElementById('examSubject')?.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        form?.reset();
        document.getElementById('examId').value = '';
        document.getElementById('examModalTitle').textContent = 'Ajouter un examen';
        document.getElementById('saveExamButton').textContent = 'Enregistrer';
        modal.querySelectorAll('.invalid-feedback').forEach(el => el.classList.add('hidden'));
        modal.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
    }

    addBtn?.addEventListener('click', openModal);

    closeBtns?.forEach(btn => btn.addEventListener('click', closeModal));

    modal?.addEventListener('click', function(e) {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });
});
</script>
@endpush
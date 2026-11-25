@extends('layouts.app')

@section('title', 'Planning | UniDay')

@section('content')
<section
    class="planner-page"
    data-planner-manager
    data-api-url="{{ url('/api/study-sessions') }}"
    data-subjects-api-url="{{ url('/api/subjects') }}"
    data-chapters-api-url="{{ url('/api/chapters') }}"
    data-availability-api-url="{{ url('/api/study-availabilities') }}"
    data-plan-api-url="{{ url('/api/study-plans') }}"
    data-login-url="{{ route('login') }}"
>
    <!-- Header -->
    <div class="page-header">
        <div>
            <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Votre organisation</p>
            <h1 class="page-title">Smart Study Planner</h1>
            <p class="page-subtitle mt-1">Planifiez vos séances d'étude selon vos matières.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="manageAvailabilityButton" class="btn-outline btn-sm">Disponibilités</button>
            <button type="button" id="generatePlanButton" class="btn-outline btn-sm">Générer mon planning</button>
            <button type="button" id="reorganizePlanButton" class="btn-outline btn-sm">Réorganiser</button>
            <button type="button" id="addSessionButton" class="btn-primary btn-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Ajouter une séance
            </button>
        </div>
    </div>

    <!-- Feedback -->
    <div id="plannerFeedback" class="mb-6 hidden" role="status" aria-live="polite"></div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-3 gap-4 mb-6 animate-in">
        <article class="stat-card p-4 text-center">
            <p class="stat-label">Programmées</p>
            <p class="stat-value text-2xl" id="plannedSessionCount">0</p>
        </article>
        <article class="stat-card p-4 text-center">
            <p class="stat-label">Terminées</p>
            <p class="stat-value text-2xl text-success" id="completedSessionCount">0</p>
        </article>
        <article class="stat-card p-4 text-center">
            <p class="stat-label">Temps planifié</p>
            <p class="stat-value text-2xl" id="plannedMinutesCount">0 min</p>
        </article>
    </div>

    <!-- Planner Panel -->
    <section class="card animate-in">
        <div class="card-header">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Sessions</p>
                    <h2 class="section-title">Votre planning</h2>
                </div>
                <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                    <div class="flex bg-surface-hover rounded-lg p-1" role="group" aria-label="Filtrer le planning">
                        <button type="button" data-planner-view="all" class="planner-view-btn px-3 py-1.5 text-sm font-medium rounded-md text-text-secondary hover:text-text transition-colors active">Toutes</button>
                        <button type="button" data-planner-view="day" class="planner-view-btn px-3 py-1.5 text-sm font-medium rounded-md text-text-secondary hover:text-text transition-colors">Jour</button>
                        <button type="button" data-planner-view="week" class="planner-view-btn px-3 py-1.5 text-sm font-medium rounded-md text-text-secondary hover:text-text transition-colors">Semaine</button>
                    </div>
                    <input type="date" id="plannerReferenceDate" class="input w-auto sm:w-[160px]" aria-label="Date de référence du planning">
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div id="plannerLoading" class="flex items-center justify-center py-12 text-text-muted" role="status">
                <svg class="animate-spin h-6 w-6 text-primary mr-3" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                </svg>
                Chargement du planning…
            </div>

            <div id="plannerList" class="divide-y divide-border" hidden></div>

            <div id="plannerEmpty" class="empty-state h-64" hidden>
                <div class="empty-state-icon">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <h2 class="empty-state-title">Aucune séance planifiée</h2>
                <p class="empty-state-description">Ajoutez une séance pour organiser votre prochain temps d'étude.</p>
                <button type="button" id="addSessionFromEmpty" class="btn-primary btn-sm mt-4">Ajouter une séance</button>
            </div>
        </div>
    </section>

    <!-- Session Modal -->
    <div id="sessionModal" class="modal-overlay hidden" tabindex="-1" aria-labelledby="sessionModalTitle" aria-hidden="true" role="dialog">
        <div class="modal-content">
            <form id="sessionForm" novalidate>
                <div class="modal-header">
                    <div>
                        <p class="text-sm font-medium text-primary uppercase tracking-wider">Votre planning</p>
                        <h2 class="modal-title text-lg font-semibold text-text" id="sessionModalTitle">Ajouter une séance</h2>
                    </div>
                    <button type="button" class="btn-ghost btn-icon p-2" data-bs-dismiss="modal" aria-label="Fermer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="modal-body space-y-5">
                    <input type="hidden" id="sessionId">

                    <div>
                        <label for="sessionTitle" class="label">Titre <span class="text-danger" aria-hidden="true">*</span></label>
                        <input class="input" id="sessionTitle" name="title" required maxlength="255">
                    </div>

                    <div>
                        <label for="sessionSubject" class="label">Matière</label>
                        <select class="input" id="sessionSubject" name="subject_id">
                            <option value="">Aucune matière</option>
                        </select>
                    </div>

                    <div>
                        <label for="sessionChapter" class="label">Chapitre <span class="text-text-muted">(facultatif)</span></label>
                        <select class="input" id="sessionChapter" name="chapter_id">
                            <option value="">Aucun chapitre</option>
                        </select>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="sessionDate" class="label">Date <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="input" id="sessionDate" name="session_date" type="date" required>
                        </div>
                        <div>
                            <label for="sessionTime" class="label">Heure <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="input" id="sessionTime" name="start_time" type="time" required>
                        </div>
                        <div>
                            <label for="sessionDuration" class="label">Durée (minutes) <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="input" id="sessionDuration" name="duration_minutes" type="number" min="15" max="480" value="60" required>
                        </div>
                        <div>
                            <label for="sessionStatus" class="label">Statut</label>
                            <select class="input" id="sessionStatus" name="status">
                                <option value="planned" selected>Planifiée</option>
                                <option value="completed">Terminée</option>
                                <option value="cancelled">Annulée</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="sessionNotes" class="label">Notes</label>
                        <textarea class="input min-h-[100px] resize-y" id="sessionNotes" name="notes" rows="3" maxlength="2000"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-outline" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" id="saveSessionButton" class="btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Availability Modal -->
    <div id="availabilityModal" class="modal-overlay hidden" tabindex="-1" aria-labelledby="availabilityModalTitle" aria-hidden="true" role="dialog">
        <div class="modal-content max-w-2xl">
            <form id="availabilityForm" novalidate>
                <div class="modal-header">
                    <div>
                        <p class="text-sm font-medium text-primary uppercase tracking-wider">Organisation hebdomadaire</p>
                        <h2 class="modal-title text-lg font-semibold text-text" id="availabilityModalTitle">Vos disponibilités</h2>
                    </div>
                    <button type="button" class="btn-ghost btn-icon p-2" data-bs-dismiss="modal" aria-label="Fermer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="modal-body">
                    <p class="text-sm text-text-muted mb-4">Ajoutez une ou plusieurs plages par jour. Les plages qui se chevauchent sont refusées.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end mb-4">
                        <div class="sm:col-span-2">
                            <label for="availabilityWeekday" class="label">Jour</label>
                            <select class="input" id="availabilityWeekday" name="weekday">
                                <option value="1">Lundi</option>
                                <option value="2">Mardi</option>
                                <option value="3">Mercredi</option>
                                <option value="4">Jeudi</option>
                                <option value="5">Vendredi</option>
                                <option value="6">Samedi</option>
                                <option value="7">Dimanche</option>
                            </select>
                        </div>
                        <div>
                            <label for="availabilityStart" class="label">De</label>
                            <input class="input" id="availabilityStart" name="start_time" type="time" value="09:00" required>
                        </div>
                        <div>
                            <label for="availabilityEnd" class="label">À</label>
                            <input class="input" id="availabilityEnd" name="end_time" type="time" value="12:00" required>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" id="saveAvailabilityButton" class="btn-primary w-full">Ajouter</button>
                        </div>
                    </div>

                    <input type="hidden" id="availabilityId">

                    <div id="availabilityFeedback" class="mb-4 hidden" role="status" aria-live="polite"></div>

                    <div id="availabilityList" class="space-y-2"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-primary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Session Modal
    const sessionModal = document.getElementById('sessionModal');
    const addSessionBtn = document.getElementById('addSessionButton');
    const addSessionEmptyBtn = document.getElementById('addSessionFromEmpty');
    const sessionCloseBtns = sessionModal?.querySelectorAll('[data-bs-dismiss="modal"]');
    const sessionForm = document.getElementById('sessionForm');

    function openSessionModal() {
        sessionModal.classList.remove('hidden');
        sessionModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        document.getElementById('sessionTitle')?.focus();
    }

    function closeSessionModal() {
        sessionModal.classList.add('hidden');
        sessionModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        sessionForm?.reset();
        document.getElementById('sessionId').value = '';
        document.getElementById('sessionModalTitle').textContent = 'Ajouter une séance';
        document.getElementById('saveSessionButton').textContent = 'Enregistrer';
    }

    addSessionBtn?.addEventListener('click', openSessionModal);
    addSessionEmptyBtn?.addEventListener('click', openSessionModal);

    sessionCloseBtns?.forEach(btn => btn.addEventListener('click', closeSessionModal));

    sessionModal?.addEventListener('click', function(e) {
        if (e.target === sessionModal) closeSessionModal();
    });

    // Availability Modal
    const availModal = document.getElementById('availabilityModal');
    const manageAvailBtn = document.getElementById('manageAvailabilityButton');
    const availCloseBtns = availModal?.querySelectorAll('[data-bs-dismiss="modal"]');

    function openAvailModal() {
        availModal.classList.remove('hidden');
        availModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeAvailModal() {
        availModal.classList.add('hidden');
        availModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    manageAvailBtn?.addEventListener('click', openAvailModal);

    availCloseBtns?.forEach(btn => btn.addEventListener('click', closeAvailModal));

    availModal?.addEventListener('click', function(e) {
        if (e.target === availModal) closeAvailModal();
    });

    // Planner view buttons
    document.querySelectorAll('.planner-view-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.planner-view-btn').forEach(b => {
                b.classList.remove('active', 'bg-primary', 'text-white', 'shadow-sm');
                b.classList.add('text-text-secondary', 'hover:text-text');
            });
            this.classList.add('active', 'bg-primary', 'text-white', 'shadow-sm');
            this.classList.remove('text-text-secondary', 'hover:text-text');
        });
    });

    // Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (!sessionModal?.classList.contains('hidden')) closeSessionModal();
            if (!availModal?.classList.contains('hidden')) closeAvailModal();
        }
    });
});
</script>
@endpush
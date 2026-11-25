@extends('layouts.app')

@section('title', 'Devoirs | UniDay')

@section('content')
<section
    class="tasks-page"
    data-task-manager
    data-api-url="{{ url('/api/tasks') }}"
    data-subjects-api-url="{{ url('/api/subjects') }}"
    data-login-url="{{ route('login') }}"
>
    <!-- Header -->
    <div class="page-header">
        <div>
            <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Votre espace étudiant</p>
            <h1 class="page-title">Vos devoirs</h1>
            <p class="page-subtitle mt-1">Suivez vos prochaines échéances et l'avancement de votre travail.</p>
        </div>
        <button type="button" id="addTaskButton" class="btn-primary btn-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Ajouter un devoir
        </button>
    </div>

    <!-- Feedback -->
    <div id="tasksFeedback" class="mb-6 hidden" role="status" aria-live="polite"></div>

    <!-- Filters -->
    <form id="taskFilters" class="card mb-6 p-4 sm:p-5" aria-label="Filtres des devoirs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
            <div class="lg:col-span-2">
                <label for="taskSearch" class="label">Rechercher un titre</label>
                <input
                    type="search"
                    id="taskSearch"
                    maxlength="255"
                    placeholder="Ex. réviser les fonctions"
                    class="input"
                >
            </div>
            <div>
                <label for="taskSubjectFilter" class="label">Matière</label>
                <select class="input" id="taskSubjectFilter">
                    <option value="">Toutes les matières</option>
                </select>
            </div>
            <div>
                <label for="taskStatusFilter" class="label">Statut</label>
                <select class="input" id="taskStatusFilter">
                    <option value="">Tous les statuts</option>
                    <option value="pending">À faire</option>
                    <option value="in_progress">En cours</option>
                    <option value="completed">Terminée</option>
                </select>
            </div>
            <div>
                <label for="taskPriorityFilter" class="label">Priorité</label>
                <select class="input" id="taskPriorityFilter">
                    <option value="">Toutes les priorités</option>
                    <option value="low">Basse</option>
                    <option value="medium">Moyenne</option>
                    <option value="high">Haute</option>
                </select>
            </div>
            <div>
                <label for="taskDueDateOrder" class="label">Tri par date limite</label>
                <select class="input" id="taskDueDateOrder">
                    <option value="asc">Plus proche d'abord</option>
                    <option value="desc">Plus éloignée d'abord</option>
                </select>
            </div>
            <div class="lg:col-span-6">
                <button type="reset" id="resetTaskFilters" class="btn-outline btn-sm">Réinitialiser les filtres</button>
            </div>
        </div>
    </form>

    <!-- Loading -->
    <div id="tasksLoading" class="flex items-center justify-center py-12 text-text-muted" role="status">
        <svg class="animate-spin h-6 w-6 text-primary mr-3" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
        </svg>
        Chargement de vos devoirs…
    </div>

    <!-- Tasks List -->
    <div id="tasksList" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4" role="list" aria-label="Liste de vos devoirs" hidden></div>

    <!-- Empty State -->
    <section id="tasksEmpty" class="card animate-in" aria-live="polite" hidden>
        <div class="empty-state h-64">
            <div class="empty-state-icon">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </div>
            <h2 class="empty-state-title" id="tasksEmptyTitle">Aucun devoir pour le moment</h2>
            <p class="empty-state-description" id="tasksEmptyDescription">Ajoutez votre premier devoir pour suivre vos échéances.</p>
            <button type="button" id="addTaskFromEmpty" data-open-task-form class="btn-primary btn-sm mt-4">Ajouter un devoir</button>
        </div>
    </section>

    <!-- Task Modal -->
    <div id="taskModal" class="modal-overlay hidden" tabindex="-1" aria-labelledby="taskModalTitle" aria-hidden="true" role="dialog">
        <div class="modal-content max-w-xl">
            <form id="taskForm" novalidate>
                <div class="modal-header">
                    <div>
                        <p class="text-sm font-medium text-primary uppercase tracking-wider">Votre espace étudiant</p>
                        <h2 class="modal-title text-lg font-semibold text-text" id="taskModalTitle">Ajouter un devoir</h2>
                    </div>
                    <button type="button" class="btn-ghost btn-icon p-2" data-bs-dismiss="modal" aria-label="Fermer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="modal-body space-y-5">
                    <input type="hidden" id="taskId">

                    <div>
                        <label for="taskTitle" class="label">Titre <span class="text-danger" aria-hidden="true">*</span></label>
                        <input
                            class="input"
                            id="taskTitle"
                            name="title"
                            type="text"
                            maxlength="255"
                            required
                            aria-describedby="taskTitleError"
                        >
                        <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="taskTitleError" data-error-for="title"></div>
                    </div>

                    <div>
                        <label for="taskDescription" class="label">Description <span class="text-text-muted">(facultative)</span></label>
                        <textarea
                            class="input min-h-[100px] resize-y"
                            id="taskDescription"
                            name="description"
                            rows="3"
                            aria-describedby="taskDescriptionError"
                        ></textarea>
                        <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="taskDescriptionError" data-error-for="description"></div>
                    </div>

                    <div>
                        <label for="taskSubject" class="label">Matière</label>
                        <select class="input" id="taskSubject" name="subject_id">
                            <option value="">Aucune matière</option>
                        </select>
                        <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="taskSubjectError" data-error-for="subject_id"></div>
                    </div>

                    <div>
                        <label for="taskDueDate" class="label">Date limite <span class="text-danger" aria-hidden="true">*</span></label>
                        <input
                            class="input"
                            id="taskDueDate"
                            name="due_date"
                            type="date"
                            required
                            aria-describedby="taskDueDateError"
                        >
                        <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="taskDueDateError" data-error-for="due_date"></div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="taskPriority" class="label">Priorité</label>
                            <select class="input" id="taskPriority" name="priority">
                                <option value="low">Basse</option>
                                <option value="medium" selected>Moyenne</option>
                                <option value="high">Haute</option>
                            </select>
                            <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="taskPriorityError" data-error-for="priority"></div>
                        </div>
                        <div>
                            <label for="taskStatus" class="label">Statut</label>
                            <select class="input" id="taskStatus" name="status">
                                <option value="pending" selected>À faire</option>
                                <option value="in_progress">En cours</option>
                                <option value="completed">Terminée</option>
                            </select>
                            <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="taskStatusError" data-error-for="status"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-outline" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" id="saveTaskButton" class="btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
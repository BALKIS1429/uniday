@extends('layouts.app')

@section('title', 'Matières | UniDay')

@section('content')
<section
    class="subjects-page"
    data-subject-manager
    data-api-url="{{ url('/api/subjects') }}"
    data-chapters-api-url="{{ url('/api/chapters') }}"
    data-login-url="{{ route('login') }}"
>
    <!-- Header -->
    <div class="page-header">
        <div>
            <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Votre espace étudiant</p>
            <h1 class="page-title">Vos matières</h1>
            <p class="page-subtitle mt-1">Gardez vos cours importants réunis au même endroit.</p>
        </div>
        <button type="button" id="addSubjectButton" class="btn-primary btn-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Ajouter une matière
        </button>
    </div>

    <!-- Feedback -->
    <div id="subjectsFeedback" class="mb-6 hidden" role="status" aria-live="polite"></div>

    <!-- Loading -->
    <div id="subjectsLoading" class="flex items-center justify-center py-12 text-text-muted" role="status">
        <svg class="animate-spin h-6 w-6 text-primary mr-3" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
        </svg>
        Chargement de vos matières…
    </div>

    <!-- Subjects Grid -->
    <div id="subjectsList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4" role="list" aria-label="Liste de vos matières" hidden></div>

    <!-- Empty State -->
    <section id="subjectsEmpty" class="card animate-in" hidden>
        <div class="empty-state h-64">
            <div class="empty-state-icon">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
            <h2 class="empty-state-title">Aucune matière pour le moment</h2>
            <p class="empty-state-description">Ajoutez votre première matière pour commencer à organiser votre espace.</p>
            <button type="button" data-open-subject-form class="btn-primary btn-sm mt-4">Ajouter une matière</button>
        </div>
    </section>

    <!-- Subject Modal -->
    <div id="subjectModal" class="modal-overlay hidden" tabindex="-1" aria-labelledby="subjectModalTitle" aria-hidden="true" role="dialog">
        <div class="modal-content">
            <form id="subjectForm" novalidate>
                <div class="modal-header">
                    <div>
                        <p class="text-sm font-medium text-primary uppercase tracking-wider">Votre espace étudiant</p>
                        <h2 class="modal-title text-lg font-semibold text-text" id="subjectModalTitle">Ajouter une matière</h2>
                    </div>
                    <button type="button" class="btn-ghost btn-icon p-2" data-bs-dismiss="modal" aria-label="Fermer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="modal-body space-y-5">
                    <input type="hidden" id="subjectId">

                    <div>
                        <label for="subjectName" class="label">Nom de la matière <span class="text-danger" aria-hidden="true">*</span></label>
                        <input
                            class="input"
                            id="subjectName"
                            name="name"
                            type="text"
                            maxlength="255"
                            required
                            aria-describedby="subjectNameError"
                        >
                        <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="subjectNameError" data-error-for="name"></div>
                    </div>

                    <div>
                        <label for="subjectDescription" class="label">Description <span class="text-text-muted">(facultative)</span></label>
                        <textarea
                            class="input min-h-[100px] resize-y"
                            id="subjectDescription"
                            name="description"
                            rows="3"
                            aria-describedby="subjectDescriptionError"
                        ></textarea>
                        <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="subjectDescriptionError" data-error-for="description"></div>
                    </div>

                    <div>
                        <label for="subjectDifficulty" class="label">Difficulté</label>
                        <select class="input" id="subjectDifficulty" name="difficulty">
                            <option value="easy">Facile</option>
                            <option value="medium" selected>Moyenne</option>
                            <option value="hard">Difficile</option>
                        </select>
                    </div>

                    <div>
                        <label for="subjectNotes" class="label">Notes personnelles <span class="text-text-muted">(facultatives)</span></label>
                        <textarea class="input min-h-[80px] resize-y" id="subjectNotes" name="notes" rows="2" maxlength="2000"></textarea>
                    </div>

                    <div>
                        <div class="flex items-center mb-3">
                            <input type="checkbox" id="subjectColorEnabled" class="w-4 h-4 rounded border-border text-primary focus:ring-primary/20">
                            <label for="subjectColorEnabled" class="ml-3 text-sm font-medium text-text-secondary cursor-pointer">Choisir une couleur</label>
                        </div>
                        <div class="subject-color-control" id="subjectColorControl" style="display: none;">
                            <label for="subjectColor" class="label">Couleur <span class="text-text-muted">(facultative)</span></label>
                            <input
                                class="input h-11 w-16 cursor-pointer p-1"
                                id="subjectColor"
                                name="color"
                                type="color"
                                value="#635bff"
                                disabled
                                aria-describedby="subjectColorError"
                            >
                            <div class="invalid-feedback mt-1.5 text-sm text-danger hidden" id="subjectColorError" data-error-for="color"></div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-outline" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" id="saveSubjectButton" class="btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Chapter Manager Section -->
    <section class="chapter-manager mt-10" data-chapter-manager>
        <div class="section-header">
            <div>
                <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Révisions</p>
                <h2 class="section-title">Chapitres</h2>
                <p class="page-subtitle mt-1">Suivez votre progression et le temps estimé pour chaque chapitre.</p>
            </div>
            <button type="button" id="addChapterButton" class="btn-primary btn-sm" disabled>Ajouter un chapitre</button>
        </div>

        <div id="chaptersFeedback" class="mb-4 hidden" role="status" aria-live="polite"></div>

        <div class="mb-4">
            <label for="chapterSubjectFilter" class="label">Matière</label>
            <select class="input" id="chapterSubjectFilter">
                <option value="">Toutes les matières</option>
            </select>
        </div>

        <div id="chaptersLoading" class="flex items-center justify-center py-8 text-text-muted" role="status">
            <svg class="animate-spin h-5 w-5 text-primary mr-2" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
            </svg>
            Chargement des chapitres…
        </div>

        <div id="chaptersList" class="space-y-3" hidden></div>

        <div id="chaptersEmpty" class="card animate-in" hidden>
            <div class="empty-state h-48">
                <div class="empty-state-icon">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <h3 class="empty-state-title">Aucun chapitre pour le moment</h3>
                <p class="empty-state-description">Ajoutez les chapitres à réviser pour générer un planning pertinent.</p>
            </div>
        </div>
    </section>

    <!-- Chapter Modal -->
    <div id="chapterModal" class="modal-overlay hidden" tabindex="-1" aria-labelledby="chapterModalTitle" aria-hidden="true" role="dialog">
        <div class="modal-content">
            <form id="chapterForm" novalidate>
                <div class="modal-header">
                    <div>
                        <p class="text-sm font-medium text-primary uppercase tracking-wider">Révisions</p>
                        <h2 class="modal-title text-lg font-semibold text-text" id="chapterModalTitle">Ajouter un chapitre</h2>
                    </div>
                    <button type="button" class="btn-ghost btn-icon p-2" data-bs-dismiss="modal" aria-label="Fermer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="modal-body space-y-5">
                    <input type="hidden" id="chapterId">

                    <div>
                        <label for="chapterSubject" class="label">Matière <span class="text-danger" aria-hidden="true">*</span></label>
                        <select class="input" id="chapterSubject" name="subject_id" required></select>
                    </div>

                    <div>
                        <label for="chapterTitle" class="label">Nom du chapitre <span class="text-danger" aria-hidden="true">*</span></label>
                        <input class="input" id="chapterTitle" name="title" maxlength="255" required>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="chapterMinutes" class="label">Temps estimé (minutes) <span class="text-danger" aria-hidden="true">*</span></label>
                            <input class="input" id="chapterMinutes" name="estimated_minutes" type="number" min="15" max="960" value="60" required>
                        </div>
                        <div>
                            <label for="chapterProgress" class="label">Progression (%)</label>
                            <input class="input" id="chapterProgress" name="progress_percentage" type="number" min="0" max="100" value="0">
                        </div>
                    </div>

                    <div>
                        <label for="chapterNotes" class="label">Notes <span class="text-text-muted">(facultatives)</span></label>
                        <textarea class="input min-h-[80px] resize-y" id="chapterNotes" name="notes" rows="2" maxlength="2000"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-outline" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" id="saveChapterButton" class="btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
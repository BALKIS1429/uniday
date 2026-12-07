const sidebar = document.querySelector('#sidebar');
const menuButton = document.querySelector('#menuButton');
const sidebarBackdrop = document.querySelector('#sidebarBackdrop');

function setSidebar(open) {
    sidebar?.classList.toggle('open', open);
    sidebarBackdrop?.classList.toggle('open', open);
    menuButton?.setAttribute('aria-expanded', String(open));
}

menuButton?.addEventListener('click', () => {
    setSidebar(!sidebar?.classList.contains('open'));
});

sidebarBackdrop?.addEventListener('click', () => setSidebar(false));

window.addEventListener('resize', () => {
    if (window.matchMedia('(min-width: 1024px)').matches) {
        setSidebar(false);
    }
});

const userMenuButton = document.querySelector('#userMenuButton');
const userMenu = document.querySelector('#userMenu');

if (userMenuButton && userMenu) {
    userMenuButton.addEventListener('click', (event) => {
        event.stopPropagation();
        const isHidden = userMenu.classList.toggle('hidden');
        userMenuButton.setAttribute('aria-expanded', String(!isHidden));
    });

    document.addEventListener('click', (event) => {
        if (!userMenuButton.contains(event.target) && !userMenu.contains(event.target)) {
            userMenu.classList.add('hidden');
            userMenuButton.setAttribute('aria-expanded', 'false');
        }
    });
}

/**
 * Lightweight modal controller shared by all application modals.
 * It intentionally follows the small subset of the Bootstrap modal API
 * used by the managers (show / hide / hide.bs.modal).
 */
function createModal(element) {
    if (!element) {
        return { show: () => {}, hide: () => {} };
    }

    if (element.__modalApi) {
        return element.__modalApi;
    }

    let lastFocused = null;
    const focusableSelector = 'input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), a[href]';

    function show() {
        lastFocused = document.activeElement;
        element.classList.remove('hidden');
        element.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');

        window.setTimeout(() => {
            const target = element.querySelector('[autofocus]') || element.querySelector(focusableSelector);
            target?.focus();
        }, 40);
    }

    function hide() {
        if (element.classList.contains('hidden')) {
            return;
        }

        element.classList.add('hidden');
        element.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        element.dispatchEvent(new Event('hide.bs.modal'));

        if (lastFocused instanceof HTMLElement) {
            lastFocused.focus();
        }
    }

    element.querySelectorAll('[data-bs-dismiss="modal"], [data-modal-dismiss]').forEach((button) => {
        button.addEventListener('click', hide);
    });

    element.addEventListener('click', (event) => {
        if (event.target === element) {
            hide();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !element.classList.contains('hidden')) {
            hide();
        }
    });

    element.__modalApi = { show, hide };

    return element.__modalApi;
}

class ApiRequestError extends Error {
    constructor(status, payload) {
        super(payload?.message || 'La demande n’a pas abouti.');
        this.status = status;
        this.validationErrors = payload?.errors || {};
    }
}

async function requestApi(url, options = {}) {
    const method = options.method || 'GET';
    const headers = new Headers({
        Accept: 'application/json',
    });

    if (options.body !== undefined) {
        headers.set('Content-Type', 'application/json');
    }

    if (method.toUpperCase() !== 'GET') {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        if (!csrfToken) {
            throw new Error('Le jeton de sécurité est introuvable. Rechargez la page puis réessayez.');
        }

        headers.set('X-CSRF-TOKEN', csrfToken);
    }

    const response = await fetch(url, {
        ...options,
        method,
        headers,
        credentials: 'same-origin',
    });
    const contentType = response.headers.get('content-type') || '';
    let payload = null;

    if (response.status !== 204) {
        if (!contentType.includes('application/json')) {
            throw new Error('Le serveur a renvoyé une réponse inattendue.');
        }

        payload = await response.json();
    }

    if (!response.ok) {
        throw new ApiRequestError(response.status, payload);
    }

    return payload;
}

function initializeSubjectManager() {
    const manager = document.querySelector('[data-subject-manager]');

    if (!manager) {
        return;
    }

    const apiUrl = manager.dataset.apiUrl;
    const loginUrl = manager.dataset.loginUrl;
    const feedback = document.querySelector('#subjectsFeedback');
    const loading = document.querySelector('#subjectsLoading');
    const subjectsList = document.querySelector('#subjectsList');
    const emptyState = document.querySelector('#subjectsEmpty');
    const modalElement = document.querySelector('#subjectModal');
    const subjectModal = createModal(modalElement);
    const subjectForm = document.querySelector('#subjectForm');
    const subjectId = document.querySelector('#subjectId');
    const subjectName = document.querySelector('#subjectName');
    const subjectDescription = document.querySelector('#subjectDescription');
    const subjectDifficulty = document.querySelector('#subjectDifficulty');
    const subjectNotes = document.querySelector('#subjectNotes');
    const subjectColorEnabled = document.querySelector('#subjectColorEnabled');
    const subjectColorControl = document.querySelector('#subjectColorControl');
    const subjectColor = document.querySelector('#subjectColor');
    const modalTitle = document.querySelector('#subjectModalTitle');
    const saveButton = document.querySelector('#saveSubjectButton');
    let subjects = [];

    function showFeedback(message, variant) {
        feedback.textContent = message;
        feedback.className = `alert alert-${variant}`;
    }

    function clearFeedback() {
        feedback.textContent = '';
        feedback.className = 'alert hidden';
    }

    function clearValidationErrors() {
        subjectForm.querySelectorAll('[data-error-for]').forEach((errorElement) => {
            errorElement.textContent = '';
            errorElement.hidden = true;
            errorElement.classList.add('hidden');
        });

        subjectForm.querySelectorAll('.input-error').forEach((field) => {
            field.classList.remove('input-error');
        });
    }

    function showValidationErrors(errors) {
        Object.entries(errors).forEach(([fieldName, messages]) => {
            const field = subjectForm.elements.namedItem(fieldName);
            const errorElement = subjectForm.querySelector(`[data-error-for="${fieldName}"]`);

            if (!field || !errorElement) {
                return;
            }

            field.classList.add('input-error');
            errorElement.textContent = messages[0];
            errorElement.hidden = false;
            errorElement.classList.remove('hidden');
        });
    }

    function handleRequestError(error) {
        if (error instanceof ApiRequestError && error.status === 401) {
            window.location.assign(loginUrl);
            return;
        }

        if (error instanceof ApiRequestError && Object.keys(error.validationErrors).length > 0) {
            showValidationErrors(error.validationErrors);
            showFeedback('Vérifiez les champs signalés puis réessayez.', 'danger');
            return;
        }

        const message = error instanceof Error
            ? `Impossible de terminer l’opération : ${error.message}`
            : 'Une erreur inconnue est survenue.';

        showFeedback(message, 'danger');
    }

    function createSubjectCard(subject) {
        const card = document.createElement('article');
        card.className = 'card subject-card';
        card.setAttribute('role', 'listitem');

        const color = typeof subject.color === 'string' && CSS.supports('color', subject.color)
            ? subject.color
            : '#635bff';
        card.style.setProperty('--subject-color', color);

        const cardBody = document.createElement('div');
        cardBody.className = 'flex flex-1 flex-col';

        const heading = document.createElement('div');
        heading.className = 'flex items-start justify-between gap-3';

        const title = document.createElement('h2');
        title.className = 'subject-card-title';
        title.textContent = subject.name;

        const difficultyLabels = { easy: 'Facile', medium: 'Moyenne', hard: 'Difficile' };
        const difficultyBadge = document.createElement('span');
        difficultyBadge.className = 'badge badge-neutral shrink-0';
        difficultyBadge.textContent = difficultyLabels[subject.difficulty] || 'Moyenne';

        heading.append(title, difficultyBadge);
        cardBody.append(heading);

        if (subject.description) {
            const description = document.createElement('p');
            description.className = 'subject-card-description';
            description.textContent = subject.description;
            cardBody.append(description);
        }

        const chapters = Array.isArray(subject.chapters) ? subject.chapters : [];
        const estimatedMinutes = chapters.reduce(
            (total, chapter) => total + Number(chapter.estimated_minutes || 0),
            0,
        );
        const completedMinutes = chapters.reduce(
            (total, chapter) => total
                + Number(chapter.estimated_minutes || 0) * Number(chapter.progress_percentage || 0) / 100,
            0,
        );
        const progress = estimatedMinutes > 0
            ? Math.round(completedMinutes / estimatedMinutes * 100)
            : 0;
        const meta = document.createElement('p');
        meta.className = 'subject-card-meta';
        meta.textContent = `${chapters.length} chapitre(s) · ${Math.max(0, Math.round(estimatedMinutes - completedMinutes))} min restantes`;

        const progressTrack = document.createElement('div');
        progressTrack.className = 'subject-progress-track';
        progressTrack.setAttribute('role', 'progressbar');
        progressTrack.setAttribute('aria-valuenow', String(progress));
        progressTrack.setAttribute('aria-valuemin', '0');
        progressTrack.setAttribute('aria-valuemax', '100');
        progressTrack.setAttribute('aria-label', `Progression de révision ${subject.name}`);
        const progressBar = document.createElement('span');
        progressBar.style.width = `${progress}%`;
        progressTrack.append(progressBar);
        const progressLabel = document.createElement('span');
        progressLabel.className = 'subject-progress-label';
        progressLabel.textContent = `Progression de révision : ${progress}%`;
        cardBody.append(meta, progressTrack, progressLabel);

        const actions = document.createElement('div');
        actions.className = 'subject-card-actions';

        const editButton = document.createElement('button');
        editButton.className = 'btn-sm btn-outline-primary';
        editButton.type = 'button';
        editButton.dataset.action = 'edit';
        editButton.dataset.subjectId = String(subject.id);
        editButton.textContent = 'Modifier';

        const deleteButton = document.createElement('button');
        deleteButton.className = 'btn-sm btn-outline-danger';
        deleteButton.type = 'button';
        deleteButton.dataset.action = 'delete';
        deleteButton.dataset.subjectId = String(subject.id);
        deleteButton.textContent = 'Supprimer';

        actions.append(editButton, deleteButton);
        card.append(cardBody, actions);

        return card;
    }

    function renderSubjects() {
        subjectsList.replaceChildren(...subjects.map(createSubjectCard));
        subjectsList.hidden = subjects.length === 0;
        emptyState.hidden = subjects.length !== 0;
    }

    async function loadSubjects() {
        loading.hidden = false;
        subjectsList.hidden = true;
        emptyState.hidden = true;

        try {
            const payload = await requestApi(apiUrl);

            if (!Array.isArray(payload?.data)) {
                throw new Error('La liste des matières reçue est invalide.');
            }

            subjects = payload.data;
            renderSubjects();

            return true;
        } catch (error) {
            handleRequestError(error);

            return false;
        } finally {
            loading.hidden = true;
        }
    }

    function syncColorControl() {
        subjectColor.disabled = !subjectColorEnabled.checked;

        if (subjectColorControl) {
            subjectColorControl.style.display = subjectColorEnabled.checked ? 'block' : 'none';
        }
    }

    function resetSubjectForm() {
        subjectForm.reset();
        subjectId.value = '';
        subjectColor.value = '#635bff';
        subjectColorEnabled.checked = false;
        syncColorControl();
        subjectDifficulty.value = 'medium';
        subjectNotes.value = '';
        clearValidationErrors();
        clearFeedback();
    }

    modalElement.addEventListener('hide.bs.modal', () => {
        if (!saveButton.disabled) {
            clearValidationErrors();
            clearFeedback();
        }
    });

    function openCreateForm() {
        resetSubjectForm();
        modalTitle.textContent = 'Ajouter une matière';
        subjectModal.show();
    }

    function openEditForm(subject) {
        resetSubjectForm();
        subjectId.value = String(subject.id);
        subjectName.value = subject.name;
        subjectDescription.value = subject.description || '';
        subjectDifficulty.value = subject.difficulty || 'medium';
        subjectNotes.value = subject.notes || '';

        const canEditColor = typeof subject.color === 'string' && /^#[\da-f]{6}$/i.test(subject.color);
        subjectColorEnabled.checked = canEditColor;

        if (canEditColor) {
            subjectColor.value = subject.color;
        }

        syncColorControl();

        modalTitle.textContent = 'Modifier la matière';
        subjectModal.show();
    }

    document.querySelector('#addSubjectButton').addEventListener('click', openCreateForm);
    document.querySelector('[data-open-subject-form]').addEventListener('click', openCreateForm);

    subjectColorEnabled.addEventListener('change', syncColorControl);

    subjectForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearValidationErrors();
        clearFeedback();

        const id = subjectId.value;
        const payload = {
            name: subjectName.value,
            description: subjectDescription.value || null,
            color: subjectColorEnabled.checked ? subjectColor.value : null,
            difficulty: subjectDifficulty.value,
            notes: subjectNotes.value || null,
        };
        const isEditing = id !== '';

        saveButton.disabled = true;
        saveButton.textContent = 'Enregistrement…';

        try {
            await requestApi(isEditing ? `${apiUrl}/${id}` : apiUrl, {
                method: isEditing ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });

            subjectModal.hide();
            const refreshed = await loadSubjects();

            showFeedback(
                refreshed
                    ? (isEditing ? 'La matière a été modifiée.' : 'La matière a été ajoutée.')
                    : 'La modification est enregistrée, mais la liste n’a pas pu être actualisée.',
                refreshed ? 'success' : 'warning',
            );
        } catch (error) {
            handleRequestError(error);
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = 'Enregistrer';
        }
    });

    subjectsList.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const button = event.target.closest('button[data-action]');

        if (!button) {
            return;
        }

        const subject = subjects.find((item) => String(item.id) === button.dataset.subjectId);

        if (!subject) {
            return;
        }

        if (button.dataset.action === 'edit') {
            openEditForm(subject);
            return;
        }

        if (button.dataset.action !== 'delete' || !window.confirm(`Supprimer la matière « ${subject.name} » ?`)) {
            return;
        }

        button.disabled = true;

        try {
            await requestApi(`${apiUrl}/${subject.id}`, { method: 'DELETE' });
            const refreshed = await loadSubjects();

            showFeedback(
                refreshed
                    ? 'La matière a été supprimée.'
                    : 'La matière a été supprimée, mais la liste n’a pas pu être actualisée.',
                refreshed ? 'success' : 'warning',
            );
        } catch (error) {
            handleRequestError(error);
            button.disabled = false;
        }
    });

    loadSubjects();
}

initializeSubjectManager();

function initializeChapterManager() {
    const manager = document.querySelector('[data-chapter-manager]');

    if (!manager) {
        return;
    }

    const subjectManager = document.querySelector('[data-subject-manager]');
    const subjectsApiUrl = subjectManager.dataset.apiUrl;
    const apiUrl = subjectManager.dataset.chaptersApiUrl;
    const loginUrl = subjectManager.dataset.loginUrl;
    const feedback = document.querySelector('#chaptersFeedback');
    const loading = document.querySelector('#chaptersLoading');
    const list = document.querySelector('#chaptersList');
    const empty = document.querySelector('#chaptersEmpty');
    const subjectFilter = document.querySelector('#chapterSubjectFilter');
    const addButton = document.querySelector('#addChapterButton');
    const modalElement = document.querySelector('#chapterModal');
    const modal = createModal(modalElement);
    const form = document.querySelector('#chapterForm');
    const idField = document.querySelector('#chapterId');
    const subjectField = document.querySelector('#chapterSubject');
    const titleField = document.querySelector('#chapterTitle');
    const minutesField = document.querySelector('#chapterMinutes');
    const progressField = document.querySelector('#chapterProgress');
    const notesField = document.querySelector('#chapterNotes');
    const saveButton = document.querySelector('#saveChapterButton');
    let subjects = [];
    let chapters = [];

    function showFeedback(message, variant = 'success') {
        feedback.textContent = message;
        feedback.className = `alert alert-${variant}`;
    }

    function showRequestError(error) {
        if (error instanceof ApiRequestError && error.status === 401) {
            window.location.assign(loginUrl);
            return;
        }

        const validationMessage = error instanceof ApiRequestError
            ? Object.values(error.validationErrors).flat()[0]
            : null;
        showFeedback(validationMessage || error.message || 'Impossible de terminer l’opération.', 'danger');
    }

    function renderChapters() {
        const selectedSubjectId = subjectFilter.value;
        const visibleChapters = chapters.filter((chapter) => (
            selectedSubjectId === '' || String(chapter.subject_id) === selectedSubjectId
        ));
        const fragment = document.createDocumentFragment();

        visibleChapters.forEach((chapter) => {
            const row = document.createElement('article');
            row.className = 'chapter-row';

            const details = document.createElement('div');
            details.className = 'chapter-row-details';
            const heading = document.createElement('strong');
            heading.textContent = chapter.title;
            const subjectName = subjects.find((item) => item.id === chapter.subject_id)?.name || 'Matière inconnue';
            const subtitle = document.createElement('span');
            subtitle.textContent = `${subjectName} · ${chapter.estimated_minutes} min estimées`;
            details.append(heading, subtitle);

            const progress = document.createElement('div');
            progress.className = 'chapter-row-progress';
            const track = document.createElement('div');
            track.className = 'subject-progress-track';
            track.setAttribute('role', 'progressbar');
            track.setAttribute('aria-valuenow', String(chapter.progress_percentage));
            track.setAttribute('aria-valuemin', '0');
            track.setAttribute('aria-valuemax', '100');
            track.setAttribute('aria-label', `Progression du chapitre ${chapter.title}`);
            const bar = document.createElement('span');
            bar.style.width = `${chapter.progress_percentage}%`;
            track.append(bar);
            const label = document.createElement('span');
            label.textContent = `${chapter.progress_percentage}%`;
            progress.append(track, label);

            const actions = document.createElement('div');
            actions.className = 'chapter-row-actions';
            const editButton = document.createElement('button');
            editButton.type = 'button';
            editButton.className = 'btn-sm btn-outline-primary';
            editButton.dataset.chapterAction = 'edit';
            editButton.dataset.chapterId = String(chapter.id);
            editButton.textContent = 'Modifier';
            const deleteButton = document.createElement('button');
            deleteButton.type = 'button';
            deleteButton.className = 'btn-sm btn-outline-danger';
            deleteButton.dataset.chapterAction = 'delete';
            deleteButton.dataset.chapterId = String(chapter.id);
            deleteButton.textContent = 'Supprimer';
            actions.append(editButton, deleteButton);

            row.append(details, progress, actions);
            fragment.append(row);
        });

        list.replaceChildren(fragment);
        list.hidden = visibleChapters.length === 0;
        empty.hidden = visibleChapters.length !== 0;
    }

    async function loadData() {
        loading.hidden = false;
        list.hidden = true;
        empty.hidden = true;

        try {
            const [subjectsPayload, chaptersPayload] = await Promise.all([
                requestApi(subjectsApiUrl),
                requestApi(apiUrl),
            ]);
            subjects = Array.isArray(subjectsPayload?.data) ? subjectsPayload.data : [];
            chapters = Array.isArray(chaptersPayload?.data) ? chaptersPayload.data : [];

            const subjectOptions = subjects.map((item) => new Option(item.name, String(item.id)));
            subjectFilter.replaceChildren(new Option('Toutes les matières', ''), ...subjectOptions);
            subjectField.replaceChildren(...subjects.map((item) => new Option(item.name, String(item.id))));
            addButton.disabled = subjects.length === 0;
            renderChapters();
        } catch (error) {
            showRequestError(error);
        } finally {
            loading.hidden = true;
        }
    }

    function openCreateForm() {
        form.reset();
        idField.value = '';
        minutesField.value = '60';
        progressField.value = '0';
        document.querySelector('#chapterModalTitle').textContent = 'Ajouter un chapitre';
        modal.show();
    }

    function openEditForm(chapter) {
        form.reset();
        idField.value = String(chapter.id);
        subjectField.value = String(chapter.subject_id);
        titleField.value = chapter.title;
        minutesField.value = String(chapter.estimated_minutes);
        progressField.value = String(chapter.progress_percentage);
        notesField.value = chapter.notes || '';
        document.querySelector('#chapterModalTitle').textContent = 'Modifier le chapitre';
        modal.show();
    }

    addButton.addEventListener('click', openCreateForm);
    subjectFilter.addEventListener('change', renderChapters);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = idField.value;
        const payload = {
            subject_id: Number(subjectField.value),
            title: titleField.value,
            estimated_minutes: Number(minutesField.value),
            progress_percentage: Number(progressField.value),
            notes: notesField.value || null,
        };
        saveButton.disabled = true;

        try {
            await requestApi(id ? `${apiUrl}/${id}` : apiUrl, {
                method: id ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });
            modal.hide();
            await loadData();
            showFeedback(id ? 'Le chapitre a été modifié.' : 'Le chapitre a été ajouté.');
        } catch (error) {
            showRequestError(error);
        } finally {
            saveButton.disabled = false;
        }
    });

    list.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const button = event.target.closest('[data-chapter-action]');

        if (!button) {
            return;
        }

        const chapter = chapters.find((item) => String(item.id) === button.dataset.chapterId);

        if (!chapter) {
            return;
        }

        if (button.dataset.chapterAction === 'edit') {
            openEditForm(chapter);
            return;
        }

        if (!window.confirm(`Supprimer le chapitre « ${chapter.title} » ?`)) {
            return;
        }

        try {
            await requestApi(`${apiUrl}/${chapter.id}`, { method: 'DELETE' });
            await loadData();
            showFeedback('Le chapitre a été supprimé.');
        } catch (error) {
            showRequestError(error);
        }
    });

    loadData();
}

initializeChapterManager();

function initializeExamManager() {
    const manager = document.querySelector('[data-exam-manager]');

    if (!manager) {
        return;
    }

    const apiUrl = manager.dataset.apiUrl;
    const subjectsApiUrl = manager.dataset.subjectsApiUrl;
    const loginUrl = manager.dataset.loginUrl;
    const feedback = document.querySelector('#examsFeedback');
    const loading = document.querySelector('#examsLoading');
    const list = document.querySelector('#examsList');
    const empty = document.querySelector('#examsEmpty');
    const addButton = document.querySelector('#addExamButton');
    const modalElement = document.querySelector('#examModal');
    const modal = createModal(modalElement);
    const form = document.querySelector('#examForm');
    const idField = document.querySelector('#examId');
    const subjectField = document.querySelector('#examSubject');
    const dateField = document.querySelector('#examDate');
    const timeField = document.querySelector('#examTime');
    const typeField = document.querySelector('#examType');
    const notesField = document.querySelector('#examNotes');
    const saveButton = document.querySelector('#saveExamButton');
    let subjects = [];
    let exams = [];

    function showFeedback(message, variant = 'success') {
        feedback.textContent = message;
        feedback.className = `alert alert-${variant}`;
    }

    function showRequestError(error) {
        if (error instanceof ApiRequestError && error.status === 401) {
            window.location.assign(loginUrl);
            return;
        }

        const validationMessage = error instanceof ApiRequestError
            ? Object.values(error.validationErrors).flat()[0]
            : null;
        showFeedback(validationMessage || error.message || 'Impossible de terminer l’opération.', 'danger');
    }

    function daysUntil(dateValue) {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const examDate = new Date(`${dateValue}T00:00:00`);
        return Math.round((examDate.getTime() - today.getTime()) / 86400000);
    }

    function renderExams() {
        const fragment = document.createDocumentFragment();
        const sortedExams = [...exams].sort((left, right) => (
            left.exam_date.localeCompare(right.exam_date)
            || String(left.exam_time || '').localeCompare(String(right.exam_time || ''))
        ));

        sortedExams.forEach((exam) => {
            const row = document.createElement('article');
            row.className = 'sos-exam-row';
            const details = document.createElement('div');
            details.className = 'sos-exam-details';
            const name = document.createElement('strong');
            name.textContent = `${exam.subject?.name || 'Matière'} · ${exam.exam_type}`;
            const date = document.createElement('span');
            date.textContent = new Intl.DateTimeFormat('fr-FR', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }).format(new Date(`${exam.exam_date}T00:00:00`));
            details.append(name, date);

            const remaining = document.createElement('span');
            remaining.className = 'sos-exam-countdown';
            const dayCount = daysUntil(exam.exam_date);
            remaining.textContent = dayCount < 0
                ? 'Passé'
                : dayCount === 0
                    ? 'Aujourd’hui'
                    : `${dayCount} jour${dayCount > 1 ? 's' : ''} restant${dayCount > 1 ? 's' : ''}`;

            const actions = document.createElement('div');
            actions.className = 'sos-exam-actions';
            const editButton = document.createElement('button');
            editButton.type = 'button';
            editButton.className = 'btn-sm btn-outline-primary';
            editButton.dataset.examAction = 'edit';
            editButton.dataset.examId = String(exam.id);
            editButton.textContent = 'Modifier';
            const deleteButton = document.createElement('button');
            deleteButton.type = 'button';
            deleteButton.className = 'btn-sm btn-outline-danger';
            deleteButton.dataset.examAction = 'delete';
            deleteButton.dataset.examId = String(exam.id);
            deleteButton.textContent = 'Supprimer';
            actions.append(editButton, deleteButton);
            row.append(details, remaining, actions);
            fragment.append(row);
        });

        list.replaceChildren(fragment);
        list.hidden = sortedExams.length === 0;
        empty.hidden = sortedExams.length !== 0;
    }

    async function loadData() {
        loading.hidden = false;
        list.hidden = true;
        empty.hidden = true;

        try {
            const [subjectsPayload, examsPayload] = await Promise.all([
                requestApi(subjectsApiUrl),
                requestApi(apiUrl),
            ]);
            subjects = Array.isArray(subjectsPayload?.data) ? subjectsPayload.data : [];
            exams = Array.isArray(examsPayload?.data) ? examsPayload.data : [];
            subjectField.replaceChildren(...subjects.map((subject) => new Option(subject.name, String(subject.id))));
            addButton.disabled = subjects.length === 0;
            renderExams();
        } catch (error) {
            showRequestError(error);
        } finally {
            loading.hidden = true;
        }
    }

    function resetForm() {
        form.reset();
        idField.value = '';
        dateField.min = new Date().toLocaleDateString('en-CA');
    }

    function openCreateForm() {
        resetForm();
        document.querySelector('#examModalTitle').textContent = 'Ajouter un examen';
        modal.show();
    }

    function openEditForm(exam) {
        resetForm();
        idField.value = String(exam.id);
        subjectField.value = String(exam.subject_id);
        dateField.value = exam.exam_date;
        timeField.value = exam.exam_time ? exam.exam_time.slice(0, 5) : '';
        typeField.value = exam.exam_type;
        notesField.value = exam.notes || '';
        document.querySelector('#examModalTitle').textContent = 'Modifier l’examen';
        modal.show();
    }

    addButton.addEventListener('click', openCreateForm);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = idField.value;
        const payload = {
            subject_id: Number(subjectField.value),
            exam_date: dateField.value,
            exam_time: timeField.value || null,
            exam_type: typeField.value,
            notes: notesField.value || null,
        };
        saveButton.disabled = true;

        try {
            await requestApi(id ? `${apiUrl}/${id}` : apiUrl, {
                method: id ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });
            modal.hide();
            await loadData();
            showFeedback(id ? 'L’examen a été modifié.' : 'L’examen a été ajouté.');
        } catch (error) {
            showRequestError(error);
        } finally {
            saveButton.disabled = false;
        }
    });

    list.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const button = event.target.closest('[data-exam-action]');

        if (!button) {
            return;
        }

        const exam = exams.find((item) => String(item.id) === button.dataset.examId);

        if (!exam) {
            return;
        }

        if (button.dataset.examAction === 'edit') {
            openEditForm(exam);
            return;
        }

        if (!window.confirm(`Supprimer l’examen « ${exam.exam_type} » ?`)) {
            return;
        }

        try {
            await requestApi(`${apiUrl}/${exam.id}`, { method: 'DELETE' });
            await loadData();
            showFeedback('L’examen a été supprimé.');
        } catch (error) {
            showRequestError(error);
        }
    });

    loadData();
}

initializeExamManager();

function initializeTaskManager() {
    const manager = document.querySelector('[data-task-manager]');

    if (!manager) {
        return;
    }

    const apiUrl = manager.dataset.apiUrl;
    const subjectsApiUrl = manager.dataset.subjectsApiUrl;
    const loginUrl = manager.dataset.loginUrl;
    const feedback = document.querySelector('#tasksFeedback');
    const loading = document.querySelector('#tasksLoading');
    const tasksList = document.querySelector('#tasksList');
    const emptyState = document.querySelector('#tasksEmpty');
    const emptyTitle = document.querySelector('#tasksEmptyTitle');
    const emptyDescription = document.querySelector('#tasksEmptyDescription');
    const addTaskFromEmpty = document.querySelector('#addTaskFromEmpty');
    const modalElement = document.querySelector('#taskModal');
    const taskModal = createModal(modalElement);
    const taskForm = document.querySelector('#taskForm');
    const taskId = document.querySelector('#taskId');
    const taskTitle = document.querySelector('#taskTitle');
    const taskDescription = document.querySelector('#taskDescription');
    const taskSubject = document.querySelector('#taskSubject');
    const taskDueDate = document.querySelector('#taskDueDate');
    const taskPriority = document.querySelector('#taskPriority');
    const taskStatus = document.querySelector('#taskStatus');
    const modalTitle = document.querySelector('#taskModalTitle');
    const saveButton = document.querySelector('#saveTaskButton');
    const filtersForm = document.querySelector('#taskFilters');
    const searchInput = document.querySelector('#taskSearch');
    const subjectFilter = document.querySelector('#taskSubjectFilter');
    const statusFilter = document.querySelector('#taskStatusFilter');
    const priorityFilter = document.querySelector('#taskPriorityFilter');
    const dueDateOrder = document.querySelector('#taskDueDateOrder');
    const resetFiltersButton = document.querySelector('#resetTaskFilters');
    let tasks = [];
    let subjects = [];
    let subjectNames = new Map();
    let loadSequence = 0;
    let searchTimeout;

    const priorityLabels = {
        low: 'Basse',
        medium: 'Moyenne',
        high: 'Haute',
    };
    const statusLabels = {
        pending: 'À faire',
        in_progress: 'En cours',
        completed: 'Terminée',
    };

    function showFeedback(message, variant) {
        feedback.textContent = message;
        feedback.className = `alert alert-${variant}`;
    }

    function clearFeedback() {
        feedback.textContent = '';
        feedback.className = 'alert hidden';
    }

    function clearValidationErrors() {
        taskForm.querySelectorAll('[data-error-for]').forEach((errorElement) => {
            errorElement.textContent = '';
            errorElement.hidden = true;
            errorElement.classList.add('hidden');
        });

        taskForm.querySelectorAll('.input-error').forEach((field) => {
            field.classList.remove('input-error');
        });
    }

    function showValidationErrors(errors) {
        Object.entries(errors).forEach(([fieldName, messages]) => {
            const field = taskForm.elements.namedItem(fieldName);
            const errorElement = taskForm.querySelector(`[data-error-for="${fieldName}"]`);

            if (!field || !errorElement) {
                return;
            }

            field.classList.add('input-error');
            errorElement.textContent = messages[0];
            errorElement.hidden = false;
            errorElement.classList.remove('hidden');
        });
    }

    function handleRequestError(error) {
        if (error instanceof ApiRequestError && error.status === 401) {
            window.location.assign(loginUrl);
            return;
        }

        if (error instanceof ApiRequestError && Object.keys(error.validationErrors).length > 0) {
            showValidationErrors(error.validationErrors);
            showFeedback('Vérifiez les champs signalés puis réessayez.', 'danger');
            return;
        }

        const message = error instanceof Error
            ? `Impossible de terminer l’opération : ${error.message}`
            : 'Une erreur inconnue est survenue.';

        showFeedback(message, 'danger');
    }

    function populateSubjectOptions() {
        const filterPlaceholder = document.createElement('option');
        filterPlaceholder.value = '';
        filterPlaceholder.textContent = 'Toutes les matières';

        const formPlaceholder = document.createElement('option');
        formPlaceholder.value = '';
        formPlaceholder.textContent = 'Aucune matière';

        const filterOptions = subjects.map((subject) => {
            const option = document.createElement('option');
            option.value = String(subject.id);
            option.textContent = subject.name;

            return option;
        });
        const formOptions = subjects.map((subject) => {
            const option = document.createElement('option');
            option.value = String(subject.id);
            option.textContent = subject.name;

            return option;
        });

        subjectFilter.replaceChildren(filterPlaceholder, ...filterOptions);
        taskSubject.replaceChildren(formPlaceholder, ...formOptions);
    }

    function formatDueDate(value) {
        const [year, month, day] = String(value).split('-').map(Number);

        if (!year || !month || !day) {
            return String(value);
        }

        const date = new Date(Date.UTC(year, month - 1, day));

        return new Intl.DateTimeFormat('fr-FR', {
            dateStyle: 'long',
            timeZone: 'UTC',
        }).format(date);
    }

    function createBadge(label, className) {
        const badge = document.createElement('span');
        badge.className = `task-badge ${className}`;
        badge.textContent = label;

        return badge;
    }

    function createTaskCard(task) {
        const card = document.createElement('article');
        card.className = 'card task-card';
        card.setAttribute('role', 'listitem');

        const cardBody = document.createElement('div');
        cardBody.className = 'task-card-body flex flex-1 flex-col';

        const subjectName = subjectNames.get(String(task.subject_id)) || 'Sans matière';
        const subject = document.createElement('span');
        subject.className = 'task-subject';
        subject.textContent = subjectName;

        const title = document.createElement('h2');
        title.className = 'task-card-title';
        title.textContent = task.title;

        cardBody.append(subject, title);

        if (task.description) {
            const description = document.createElement('p');
            description.className = 'task-card-description';
            description.textContent = task.description;
            cardBody.append(description);
        }

        const dueDate = document.createElement('p');
        dueDate.className = 'task-due-date';
        dueDate.textContent = `Échéance : ${formatDueDate(task.due_date)}`;

        const badges = document.createElement('div');
        badges.className = 'task-badges';
        badges.append(
            createBadge(priorityLabels[task.priority] || task.priority, `priority-${task.priority}`),
            createBadge(statusLabels[task.status] || task.status, `status-${task.status}`),
        );

        const actions = document.createElement('div');
        actions.className = 'task-card-actions';

        const editButton = document.createElement('button');
        editButton.className = 'btn-sm btn-outline-primary';
        editButton.type = 'button';
        editButton.dataset.action = 'edit';
        editButton.dataset.taskId = String(task.id);
        editButton.textContent = 'Modifier';

        const deleteButton = document.createElement('button');
        deleteButton.className = 'btn-sm btn-outline-danger';
        deleteButton.type = 'button';
        deleteButton.dataset.action = 'delete';
        deleteButton.dataset.taskId = String(task.id);
        deleteButton.textContent = 'Supprimer';

        actions.append(editButton, deleteButton);
        cardBody.append(dueDate, badges);
        card.append(cardBody, actions);

        return card;
    }

    function hasActiveFilters() {
        return Boolean(
            searchInput.value.trim()
            || subjectFilter.value
            || statusFilter.value
            || priorityFilter.value,
        );
    }

    function renderTasks() {
        tasksList.replaceChildren(...tasks.map(createTaskCard));
        tasksList.hidden = tasks.length === 0;
        emptyState.hidden = tasks.length !== 0;

        if (tasks.length === 0 && hasActiveFilters()) {
            emptyTitle.textContent = 'Aucun devoir ne correspond à ces filtres';
            emptyDescription.textContent = 'Modifiez vos critères ou réinitialisez les filtres pour retrouver vos devoirs.';
            addTaskFromEmpty.hidden = true;

            return;
        }

        emptyTitle.textContent = 'Aucun devoir pour le moment';
        emptyDescription.textContent = 'Ajoutez votre premier devoir pour suivre vos échéances.';
        addTaskFromEmpty.hidden = false;
    }

    function taskListUrl() {
        const parameters = new URLSearchParams();
        const search = searchInput.value.trim();

        if (search) {
            parameters.set('search', search);
        }

        if (subjectFilter.value) {
            parameters.set('subject_id', subjectFilter.value);
        }

        if (statusFilter.value) {
            parameters.set('status', statusFilter.value);
        }

        if (priorityFilter.value) {
            parameters.set('priority', priorityFilter.value);
        }

        parameters.set('due_date_order', dueDateOrder.value);

        return `${apiUrl}?${parameters.toString()}`;
    }

    async function loadTasks() {
        const currentSequence = ++loadSequence;
        loading.hidden = false;
        tasksList.hidden = true;
        emptyState.hidden = true;

        try {
            const payload = await requestApi(taskListUrl());

            if (!Array.isArray(payload?.data)) {
                throw new Error('La liste des devoirs reçue est invalide.');
            }

            if (currentSequence !== loadSequence) {
                return false;
            }

            tasks = payload.data;
            renderTasks();

            return true;
        } catch (error) {
            if (currentSequence === loadSequence) {
                handleRequestError(error);
            }

            return false;
        } finally {
            if (currentSequence === loadSequence) {
                loading.hidden = true;
            }
        }
    }

    function resetTaskForm() {
        taskForm.reset();
        taskId.value = '';
        clearValidationErrors();
        clearFeedback();
    }

    function openCreateForm() {
        resetTaskForm();
        modalTitle.textContent = 'Ajouter un devoir';
        saveButton.textContent = 'Ajouter';
        taskModal.show();
    }

    function openEditForm(task) {
        resetTaskForm();
        taskId.value = String(task.id);
        taskTitle.value = task.title;
        taskDescription.value = task.description || '';
        taskSubject.value = task.subject_id === null ? '' : String(task.subject_id);
        taskDueDate.value = task.due_date;
        taskPriority.value = task.priority;
        taskStatus.value = task.status;
        modalTitle.textContent = 'Modifier le devoir';
        saveButton.textContent = 'Enregistrer';
        taskModal.show();
    }

    modalElement.addEventListener('hide.bs.modal', () => {
        if (!saveButton.disabled) {
            clearValidationErrors();
            clearFeedback();
        }
    });

    document.querySelector('#addTaskButton').addEventListener('click', openCreateForm);
    document.querySelector('[data-open-task-form]').addEventListener('click', openCreateForm);

    taskForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearValidationErrors();
        clearFeedback();

        const id = taskId.value;
        const isEditing = id !== '';
        const payload = {
            title: taskTitle.value,
            description: taskDescription.value || null,
            subject_id: taskSubject.value || null,
            due_date: taskDueDate.value,
            priority: taskPriority.value,
            status: taskStatus.value,
        };

        saveButton.disabled = true;
        saveButton.textContent = isEditing ? 'Enregistrement…' : 'Ajout en cours…';

        try {
            await requestApi(isEditing ? `${apiUrl}/${id}` : apiUrl, {
                method: isEditing ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });

            taskModal.hide();
            const refreshed = await loadTasks();

            showFeedback(
                refreshed
                    ? (isEditing ? 'Le devoir a été modifié.' : 'Le devoir a été ajouté.')
                    : 'Le devoir est enregistré, mais la liste n’a pas pu être actualisée.',
                refreshed ? 'success' : 'warning',
            );
        } catch (error) {
            handleRequestError(error);
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = isEditing ? 'Enregistrer' : 'Ajouter';
        }
    });

    tasksList.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const button = event.target.closest('button[data-action]');

        if (!button) {
            return;
        }

        const task = tasks.find((item) => String(item.id) === button.dataset.taskId);

        if (!task) {
            return;
        }

        if (button.dataset.action === 'edit') {
            openEditForm(task);
            return;
        }

        if (button.dataset.action !== 'delete' || !window.confirm(`Supprimer le devoir « ${task.title} » ?`)) {
            return;
        }

        button.disabled = true;

        try {
            await requestApi(`${apiUrl}/${task.id}`, { method: 'DELETE' });
            const refreshed = await loadTasks();

            showFeedback(
                refreshed
                    ? 'Le devoir a été supprimé.'
                    : 'Le devoir a été supprimé, mais la liste n’a pas pu être actualisée.',
                refreshed ? 'success' : 'warning',
            );
        } catch (error) {
            handleRequestError(error);
            button.disabled = false;
        }
    });

    filtersForm.addEventListener('change', () => {
        clearFeedback();
        loadTasks();
    });

    filtersForm.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(searchTimeout);
        clearFeedback();
        loadTasks();
    });

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            clearFeedback();
            loadTasks();
        }, 250);
    });

    resetFiltersButton.addEventListener('click', () => {
        setTimeout(() => {
            clearFeedback();
            loadTasks();
        }, 0);
    });

    async function initialize() {
        try {
            const payload = await requestApi(subjectsApiUrl);

            if (!Array.isArray(payload?.data)) {
                throw new Error('La liste des matières reçue est invalide.');
            }

            subjects = payload.data;
            subjectNames = new Map(subjects.map((subject) => [String(subject.id), subject.name]));
            populateSubjectOptions();
            await loadTasks();
        } catch (error) {
            loading.hidden = true;
            handleRequestError(error);
        }
    }

    initialize();
}

initializeTaskManager();

function initializePlannerManager() {
    const manager = document.querySelector('[data-planner-manager]');

    if (!manager) {
        return;
    }

    const apiUrl = manager.dataset.apiUrl;
    const subjectsApiUrl = manager.dataset.subjectsApiUrl;
    const chaptersApiUrl = manager.dataset.chaptersApiUrl;
    const availabilityApiUrl = manager.dataset.availabilityApiUrl;
    const planApiUrl = manager.dataset.planApiUrl;
    const loginUrl = manager.dataset.loginUrl;
    const modalElement = document.querySelector('#sessionModal');
    const sessionModal = createModal(modalElement);
    const availabilityModalElement = document.querySelector('#availabilityModal');
    const availabilityModal = createModal(availabilityModalElement);
    const form = document.querySelector('#sessionForm');
    const sessionId = document.querySelector('#sessionId');
    const title = document.querySelector('#sessionTitle');
    const subject = document.querySelector('#sessionSubject');
    const chapter = document.querySelector('#sessionChapter');
    const date = document.querySelector('#sessionDate');
    const time = document.querySelector('#sessionTime');
    const duration = document.querySelector('#sessionDuration');
    const status = document.querySelector('#sessionStatus');
    const notes = document.querySelector('#sessionNotes');
    const saveButton = document.querySelector('#saveSessionButton');
    const feedback = document.querySelector('#plannerFeedback');
    const loading = document.querySelector('#plannerLoading');
    const list = document.querySelector('#plannerList');
    const empty = document.querySelector('#plannerEmpty');
    const plannedCount = document.querySelector('#plannedSessionCount');
    const completedCount = document.querySelector('#completedSessionCount');
    const plannedMinutes = document.querySelector('#plannedMinutesCount');
    const referenceDate = document.querySelector('#plannerReferenceDate');
    const availabilityForm = document.querySelector('#availabilityForm');
    const availabilityId = document.querySelector('#availabilityId');
    const availabilityWeekday = document.querySelector('#availabilityWeekday');
    const availabilityStart = document.querySelector('#availabilityStart');
    const availabilityEnd = document.querySelector('#availabilityEnd');
    const availabilityList = document.querySelector('#availabilityList');
    const availabilityFeedback = document.querySelector('#availabilityFeedback');
    const saveAvailabilityButton = document.querySelector('#saveAvailabilityButton');
    const weekdayNames = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
    let sessions = [];
    let subjects = [];
    let chapters = [];
    let availabilities = [];
    let viewMode = 'all';
    let editingSession = null;

    function showFeedback(message, variant = 'success') {
        feedback.textContent = message;
        feedback.className = `alert alert-${variant}`;
    }

    function showAvailabilityFeedback(message, variant = 'success') {
        availabilityFeedback.textContent = message;
        availabilityFeedback.className = `alert alert-${variant} mt-3`;
    }

    function clearValidationErrors() {
        form.querySelectorAll('[data-error-for]').forEach((errorElement) => {
            errorElement.textContent = '';
            errorElement.hidden = true;
            errorElement.classList.add('hidden');
        });

        form.querySelectorAll('.input-error').forEach((field) => {
            field.classList.remove('input-error');
        });
    }

    function showValidationErrors(errors) {
        Object.entries(errors).forEach(([fieldName, messages]) => {
            const field = form.elements.namedItem(fieldName);
            const errorElement = form.querySelector(`[data-error-for="${fieldName}"]`);
            const message = Array.isArray(messages) ? messages[0] : messages;

            if (!field || !errorElement || !message) {
                return;
            }

            field.classList.add('input-error');
            errorElement.textContent = message;
            errorElement.hidden = false;
            errorElement.classList.remove('hidden');
        });
    }

    function sessionFormValue(name) {
        const control = form.elements.namedItem(name);

        return control && 'value' in control ? String(control.value) : '';
    }

    function handleSessionRequestError(error) {
        if (error instanceof ApiRequestError && error.status === 401) {
            window.location.assign(loginUrl);
            return;
        }

        if (error instanceof ApiRequestError && Object.keys(error.validationErrors).length > 0) {
            showValidationErrors(error.validationErrors);
            showFeedback('Vérifiez les champs signalés puis réessayez.', 'danger');
            return;
        }

        showFeedback(error.message || 'La séance n’a pas pu être enregistrée.', 'danger');
    }

    function localDateValue(value = new Date()) {
        const dateValue = new Date(value);
        const year = dateValue.getFullYear();
        const month = String(dateValue.getMonth() + 1).padStart(2, '0');
        const day = String(dateValue.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function dateValue(value) {
        return String(value || '').slice(0, 10);
    }

    function timeValue(value) {
        return String(value || '').slice(0, 5);
    }

    function resetForm() {
        form.reset();
        sessionId.value = '';
        duration.value = '60';
        editingSession = null;
        clearValidationErrors();
        renderChapterOptions();
    }

    function openCreate() {
        resetForm();
        document.querySelector('#sessionModalTitle').textContent = 'Ajouter une séance';
        sessionModal.show();
    }

    function openEdit(session) {
        resetForm();
        editingSession = session;
        sessionId.value = String(session.id);
        title.value = session.title;
        subject.value = session.subject_id ? String(session.subject_id) : '';
        renderChapterOptions();
        chapter.value = session.chapter_id ? String(session.chapter_id) : '';
        date.value = dateValue(session.session_date);
        time.value = timeValue(session.start_time);
        duration.value = String(session.duration_minutes);
        status.value = session.status;
        notes.value = session.notes || '';
        document.querySelector('#sessionModalTitle').textContent = 'Modifier la séance';
        sessionModal.show();
    }

    async function loadSubjects() {
        try {
            const payload = await requestApi(subjectsApiUrl);
            subjects = Array.isArray(payload?.data) ? payload.data : [];
            subject.replaceChildren(
                ...[
                    new Option('Aucune matière', ''),
                    ...subjects.map((item) => new Option(item.name, String(item.id))),
                ],
            );
            renderChapterOptions();
        } catch (error) {
            if (error instanceof ApiRequestError && error.status === 401) {
                window.location.assign(loginUrl);
            }
        }
    }

    async function loadChapters() {
        try {
            const payload = await requestApi(chaptersApiUrl);
            chapters = Array.isArray(payload?.data) ? payload.data : [];
            renderChapterOptions();
        } catch (error) {
            if (error instanceof ApiRequestError && error.status === 401) {
                window.location.assign(loginUrl);
            }
        }
    }

    function renderChapterOptions() {
        const selectedSubject = subject.value;
        const options = chapters
            .filter((item) => selectedSubject === '' || String(item.subject_id) === selectedSubject)
            .map((item) => new Option(item.title, String(item.id)));
        const selectedChapter = chapter.value;
        chapter.replaceChildren(new Option('Aucun chapitre', ''), ...options);

        if (options.some((option) => option.value === selectedChapter)) {
            chapter.value = selectedChapter;
        }
    }

    function formatDate(value) {
        return new Intl.DateTimeFormat('fr-FR', {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
        }).format(new Date(`${dateValue(value)}T00:00:00`));
    }

    function getVisibleSessions() {
        if (viewMode === 'all') {
            return sessions;
        }

        const reference = new Date(`${referenceDate.value}T00:00:00`);

        if (viewMode === 'day') {
            return sessions.filter((session) => dateValue(session.session_date) === referenceDate.value);
        }

        if (viewMode === 'month') {
            const monthStart = new Date(reference.getFullYear(), reference.getMonth(), 1);
            const monthEnd = new Date(reference.getFullYear(), reference.getMonth() + 1, 1);

            return sessions.filter((session) => {
                const sessionDate = new Date(`${dateValue(session.session_date)}T00:00:00`);

                return sessionDate >= monthStart && sessionDate < monthEnd;
            });
        }

        const weekStart = new Date(reference);
        weekStart.setDate(reference.getDate() - ((reference.getDay() + 6) % 7));
        const weekEnd = new Date(weekStart);
        weekEnd.setDate(weekStart.getDate() + 7);

        return sessions.filter((session) => {
            const sessionDate = new Date(`${dateValue(session.session_date)}T00:00:00`);

            return sessionDate >= weekStart && sessionDate < weekEnd;
        });
    }

    function renderSessions() {
        list.replaceChildren();

        const visibleSessions = getVisibleSessions();

        if (visibleSessions.length === 0) {
            list.hidden = true;
            empty.hidden = false;
            return;
        }

        empty.hidden = true;
        list.hidden = false;

        visibleSessions.forEach((session) => {
            const card = document.createElement('article');
            card.className = 'planner-session';
            const dateDetails = document.createElement('div');
            dateDetails.className = 'planner-session-date';
            const formattedDate = document.createElement('strong');
            formattedDate.textContent = formatDate(session.session_date);
            const startTime = document.createElement('span');
            startTime.textContent = timeValue(session.start_time);
            dateDetails.append(formattedDate, startTime);

            const details = document.createElement('div');
            details.className = 'planner-session-info';
            const subjectName = document.createElement('span');
            subjectName.textContent = session.subject?.name || 'Sans matière';
            const sessionTitle = document.createElement('strong');
            sessionTitle.textContent = session.title;
            const chapterDetails = document.createElement('p');
            chapterDetails.textContent = session.chapter
                ? `${session.chapter.title} · progression ${session.chapter.progress_percentage}%`
                : `${session.duration_minutes} minutes`;
            const origin = document.createElement('p');
            origin.textContent = session.origin === 'generated' ? 'Séance automatique' : 'Séance manuelle';
            details.append(subjectName, sessionTitle, chapterDetails, origin);

            const displayedStatus = session.postponed_at
                ? 'Reportée'
                : session.status === 'completed'
                    ? 'Terminée'
                    : session.status === 'cancelled'
                        ? 'Annulée'
                        : 'Planifiée';
            const statusBadge = document.createElement('span');
            statusBadge.className = `planner-status planner-status-${session.postponed_at ? 'postponed' : session.status}`;
            statusBadge.textContent = displayedStatus;

            const actions = document.createElement('div');
            actions.className = 'planner-session-actions';
            if (session.status === 'planned') {
                const completeButton = document.createElement('button');
                completeButton.type = 'button';
                completeButton.className = 'btn-sm btn-outline-success';
                completeButton.dataset.completeSession = String(session.id);
                completeButton.textContent = 'Terminer';
                const postponeButton = document.createElement('button');
                postponeButton.type = 'button';
                postponeButton.className = 'btn-sm btn-outline-secondary';
                postponeButton.dataset.postponeSession = String(session.id);
                postponeButton.textContent = 'Reporter';
                actions.append(completeButton, postponeButton);
            }
            if (session.status !== 'completed') {
                const editButton = document.createElement('button');
                editButton.type = 'button';
                editButton.className = 'btn-sm btn-outline-primary';
                editButton.dataset.editSession = String(session.id);
                editButton.textContent = 'Modifier';
                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.className = 'btn-sm btn-outline-danger';
                deleteButton.dataset.deleteSession = String(session.id);
                deleteButton.textContent = 'Supprimer';
                actions.append(editButton, deleteButton);
            }
            card.append(dateDetails, details, statusBadge, actions);
            list.append(card);
        });

        const plannedSessions = sessions.filter((item) => item.status === 'planned');

        plannedCount.textContent = String(plannedSessions.length);
        completedCount.textContent = String(sessions.filter((item) => item.status === 'completed').length);
        plannedMinutes.textContent = `${plannedSessions.reduce((total, item) => total + Number(item.duration_minutes || 0), 0)} min`;
    }

    async function loadSessions() {
        loading.hidden = false;
        list.hidden = true;
        empty.hidden = true;

        try {
            const payload = await requestApi(apiUrl);
            sessions = Array.isArray(payload?.data) ? payload.data : [];
            renderSessions();
        } catch (error) {
            if (error instanceof ApiRequestError && error.status === 401) {
                window.location.assign(loginUrl);
                return;
            }
            showFeedback(error.message || 'Le planning n’a pas pu être chargé.', 'danger');
        } finally {
            loading.hidden = true;
        }
    }

    function renderAvailabilities() {
        availabilityList.replaceChildren();
        const fragment = document.createDocumentFragment();

        availabilities.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'availability-row';
            const label = document.createElement('strong');
            label.textContent = `${weekdayNames[item.weekday - 1]} · ${timeValue(item.start_time)}–${timeValue(item.end_time)}`;
            const actions = document.createElement('div');
            actions.className = 'availability-actions';
            const editButton = document.createElement('button');
            editButton.type = 'button';
            editButton.className = 'btn-sm btn-outline-primary';
            editButton.dataset.availabilityAction = 'edit';
            editButton.dataset.availabilityId = String(item.id);
            editButton.textContent = 'Modifier';
            const deleteButton = document.createElement('button');
            deleteButton.type = 'button';
            deleteButton.className = 'btn-sm btn-outline-danger';
            deleteButton.dataset.availabilityAction = 'delete';
            deleteButton.dataset.availabilityId = String(item.id);
            deleteButton.textContent = 'Supprimer';
            actions.append(editButton, deleteButton);
            row.append(label, actions);
            fragment.append(row);
        });

        availabilityList.append(fragment);
    }

    async function loadAvailabilities() {
        try {
            const payload = await requestApi(availabilityApiUrl);
            availabilities = Array.isArray(payload?.data) ? payload.data : [];
            renderAvailabilities();
        } catch (error) {
            if (error instanceof ApiRequestError && error.status === 401) {
                window.location.assign(loginUrl);
            } else {
                showAvailabilityFeedback(error.message || 'Les disponibilités n’ont pas pu être chargées.', 'danger');
            }
        }
    }

    function resetAvailabilityForm() {
        availabilityForm.reset();
        availabilityId.value = '';
        availabilityStart.value = '09:00';
        availabilityEnd.value = '12:00';
        saveAvailabilityButton.textContent = 'Ajouter';
        availabilityFeedback.textContent = '';
        availabilityFeedback.className = 'alert mt-3 hidden';
    }

    function openAvailabilityModal() {
        resetAvailabilityForm();
        loadAvailabilities();
        availabilityModal.show();
    }

    async function submitSessionStatus(session, nextStatus) {
        const payload = {
            subject_id: session.subject_id || null,
            chapter_id: session.chapter_id || null,
            exam_id: session.exam_id || null,
            title: session.title,
            session_date: dateValue(session.session_date),
            start_time: timeValue(session.start_time),
            duration_minutes: Number(session.duration_minutes),
            status: nextStatus,
            notes: session.notes || null,
        };

        await requestApi(`${apiUrl}/${session.id}`, {
            method: 'PUT',
            body: JSON.stringify(payload),
        });
        await loadSessions();
    }

    document.querySelector('#addSessionButton').addEventListener('click', openCreate);
    document.querySelector('#addSessionFromEmpty')?.addEventListener('click', openCreate);
    document.querySelector('#manageAvailabilityButton').addEventListener('click', openAvailabilityModal);
    subject.addEventListener('change', renderChapterOptions);
    referenceDate.value = localDateValue();
    function setPlannerViewButtonState(activeButton) {
        document.querySelectorAll('[data-planner-view]').forEach((viewButton) => {
            const isActive = viewButton === activeButton;
            viewButton.classList.toggle('active', isActive);
            viewButton.classList.toggle('bg-primary', isActive);
            viewButton.classList.toggle('text-white', isActive);
            viewButton.classList.toggle('shadow-sm', isActive);
            viewButton.classList.toggle('text-text-secondary', !isActive);
            viewButton.classList.toggle('hover:text-text', !isActive);
        });
    }

    document.querySelectorAll('[data-planner-view]').forEach((button) => {
        button.addEventListener('click', () => {
            viewMode = button.dataset.plannerView;
            setPlannerViewButtonState(button);
            renderSessions();
        });
    });
    setPlannerViewButtonState(document.querySelector('[data-planner-view].active'));
    referenceDate.addEventListener('change', renderSessions);

    list.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const editButton = event.target.closest('[data-edit-session]');
        const deleteButton = event.target.closest('[data-delete-session]');
        const completeButton = event.target.closest('[data-complete-session]');
        const postponeButton = event.target.closest('[data-postpone-session]');

        if (editButton) {
            const session = sessions.find((item) => item.id === Number(editButton.dataset.editSession));
            if (session) {
                openEdit(session);
            }
            return;
        }

        if (completeButton || postponeButton) {
            const sessionIdToUpdate = Number(
                completeButton?.dataset.completeSession || postponeButton?.dataset.postponeSession
            );
            const session = sessions.find((item) => item.id === sessionIdToUpdate);

            if (!session) {
                return;
            }

            try {
                if (completeButton) {
                    await submitSessionStatus(session, 'completed');
                    showFeedback('La séance est marquée comme terminée.');
                } else {
                    await requestApi(`${apiUrl}/${session.id}/postpone`, { method: 'POST' });
                    await loadSessions();
                    showFeedback('La séance est reportée. Réorganisez le planning pour rechercher un nouveau créneau.', 'warning');
                }
            } catch (error) {
                showFeedback(error.message || 'Le statut de la séance n’a pas pu être modifié.', 'danger');
            }
            return;
        }

        if (deleteButton) {
            const session = sessions.find((item) => item.id === Number(deleteButton.dataset.deleteSession));
            if (!session || !window.confirm(`Supprimer la séance « ${session.title} » ?`)) {
                return;
            }

            try {
                await requestApi(`${apiUrl}/${session.id}`, { method: 'DELETE' });
                await loadSessions();
                showFeedback('La séance a été supprimée.');
            } catch (error) {
                showFeedback(error.message || 'La séance n’a pas pu être supprimée.', 'danger');
            }
        }
    });

    const generatePlanButton = document.querySelector('#generatePlanButton');
    const reorganizePlanButton = document.querySelector('#reorganizePlanButton');

    async function runPlanAction(endpoint, confirmMessage, failureMessage) {
        if (confirmMessage && !window.confirm(confirmMessage)) {
            return;
        }

        generatePlanButton.disabled = true;
        reorganizePlanButton.disabled = true;

        try {
            const payload = await requestApi(`${planApiUrl}/${endpoint}`, { method: 'POST' });
            await loadSessions();
            const result = payload?.data;
            const warnings = Array.isArray(result?.warnings) ? result.warnings : [];
            const generated = Number(result?.generated_count) || 0;
            const reused = Number(result?.reused_count) || 0;
            const summary = [];

            if (generated > 0) {
                summary.push(`${generated} séance(s) créée(s).`);
            }

            if (reused > 0) {
                summary.push(`${reused} séance(s) réutilisée(s).`);
            }

            if (generated === 0 && reused === 0) {
                const reason = warnings.length > 0
                    ? warnings.join(' ')
                    : 'Vérifiez vos matières, chapitres, examens et disponibilités.';

                showFeedback(
                    [result?.message || 'Aucune séance n’a été générée.', reason]
                        .filter(Boolean)
                        .join(' '),
                    'warning',
                );
                return;
            }

            showFeedback(
                [result?.message, ...summary, ...warnings].filter(Boolean).join(' '),
                warnings.length > 0 ? 'warning' : 'success',
            );
        } catch (error) {
            showFeedback(error.message || failureMessage, 'danger');
        } finally {
            generatePlanButton.disabled = false;
            reorganizePlanButton.disabled = false;
        }
    }

    generatePlanButton.addEventListener('click', () => {
        runPlanAction('generate', null, 'Le planning n’a pas pu être généré.');
    });

    reorganizePlanButton.addEventListener('click', () => {
        runPlanAction(
            'reorganize',
            'Réorganiser le planning ? Les séances automatiques à venir seront replanifiées. Les séances terminées sont conservées.',
            'Le planning n’a pas pu être réorganisé.',
        );
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearValidationErrors();
        const id = sessionId.value;
        const selectedSubjectId = subject.value;
        const linkedExamId = editingSession?.exam
            && String(editingSession.exam.subject_id) === selectedSubjectId
            ? editingSession.exam_id
            : null;
        const payload = {
            title: title.value,
            subject_id: selectedSubjectId || null,
            chapter_id: chapter.value || null,
            exam_id: linkedExamId,
            session_date: date.value,
            start_time: sessionFormValue('start_time').trim(),
            duration_minutes: Number(duration.value),
            status: status.value,
            notes: notes.value || null,
        };

        const clientErrors = {};

        if (payload.title.trim() === '') {
            clientErrors.title = ['Le titre est obligatoire.'];
        }

        if (payload.session_date === '') {
            clientErrors.session_date = ['La date est obligatoire.'];
        }

        if (payload.start_time === '') {
            clientErrors.start_time = ['L’heure de début est obligatoire.'];
        }

        if (!Number.isFinite(payload.duration_minutes) || payload.duration_minutes < 15 || payload.duration_minutes > 480) {
            clientErrors.duration_minutes = ['La durée doit être comprise entre 15 et 480 minutes.'];
        }

        if (Object.keys(clientErrors).length > 0) {
            showValidationErrors(clientErrors);
            showFeedback('Vérifiez les champs signalés puis réessayez.', 'danger');
            return;
        }

        saveButton.disabled = true;

        try {
            await requestApi(id ? `${apiUrl}/${id}` : apiUrl, {
                method: id ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });
            sessionModal.hide();
            await loadSessions();
            showFeedback(id ? 'La séance a été modifiée.' : 'La séance a été ajoutée.');
        } catch (error) {
            handleSessionRequestError(error);
        } finally {
            saveButton.disabled = false;
        }
    });

    availabilityForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = availabilityId.value;
        const payload = {
            weekday: Number(availabilityWeekday.value),
            start_time: availabilityStart.value,
            end_time: availabilityEnd.value,
        };
        saveAvailabilityButton.disabled = true;

        try {
            await requestApi(id ? `${availabilityApiUrl}/${id}` : availabilityApiUrl, {
                method: id ? 'PUT' : 'POST',
                body: JSON.stringify(payload),
            });
            resetAvailabilityForm();
            await loadAvailabilities();
            showAvailabilityFeedback(id ? 'La disponibilité a été modifiée.' : 'La disponibilité a été ajoutée.');
        } catch (error) {
            const validationMessage = error instanceof ApiRequestError
                ? Object.values(error.validationErrors).flat()[0]
                : null;
            showAvailabilityFeedback(validationMessage || error.message || 'La disponibilité n’a pas été enregistrée.', 'danger');
        } finally {
            saveAvailabilityButton.disabled = false;
        }
    });

    availabilityList.addEventListener('click', async (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const button = event.target.closest('[data-availability-action]');

        if (!button) {
            return;
        }

        const availability = availabilities.find((item) => String(item.id) === button.dataset.availabilityId);

        if (!availability) {
            return;
        }

        if (button.dataset.availabilityAction === 'edit') {
            availabilityId.value = String(availability.id);
            availabilityWeekday.value = String(availability.weekday);
            availabilityStart.value = timeValue(availability.start_time);
            availabilityEnd.value = timeValue(availability.end_time);
            saveAvailabilityButton.textContent = 'Enregistrer';
            return;
        }

        if (!window.confirm(`Supprimer la disponibilité du ${weekdayNames[availability.weekday - 1]} ?`)) {
            return;
        }

        try {
            await requestApi(`${availabilityApiUrl}/${availability.id}`, { method: 'DELETE' });
            await loadAvailabilities();
            showAvailabilityFeedback('La disponibilité a été supprimée.');
        } catch (error) {
            showAvailabilityFeedback(error.message || 'La disponibilité n’a pas pu être supprimée.', 'danger');
        }
    });

    loadSubjects();
    loadChapters();
    loadSessions();
    loadAvailabilities();
}

initializePlannerManager();

function initializeFocusTimer() {
    const manager = document.querySelector('[data-focus-timer]');

    if (!manager) {
        return;
    }

    const durations = {
        focus: 25 * 60,
        break: 5 * 60,
        long: 15 * 60,
    };
    const labels = {
        focus: 'Concentration',
        break: 'Pause courte',
        long: 'Pause longue',
    };

    let mode = 'focus';
    let remaining = durations.focus;
    let intervalId = null;
    let cycle = 1;

    const timeElement = document.querySelector('#focusTime');
    const modeLabel = document.querySelector('#focusModeLabel');
    const ring = document.querySelector('#focusRing');
    const startButton = document.querySelector('#startFocusButton');
    const pauseButton = document.querySelector('#pauseFocusButton');
    const resetButton = document.querySelector('#resetFocusButton');
    const cycleCount = document.querySelector('#focusCycleCount');

    function render() {
        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;
        timeElement.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        modeLabel.textContent = labels[mode];

        const progress = (1 - remaining / durations[mode]) * 100;
        ring.style.setProperty('--focus-progress', `${progress}%`);
        cycleCount.textContent = `${cycle} / 4`;
    }

    function stopTimer() {
        if (intervalId !== null) {
            window.clearInterval(intervalId);
            intervalId = null;
        }
    }

    function switchMode(nextMode) {
        stopTimer();
        mode = nextMode;
        remaining = durations[mode];
        startButton.textContent = 'Démarrer';
        startButton.disabled = false;
        pauseButton.disabled = true;

        document.querySelectorAll('[data-focus-mode]').forEach((button) => {
            button.classList.toggle('active', button.dataset.focusMode === mode);
        });

        render();
    }

    function advanceMode() {
        if (mode === 'focus') {
            if (cycle >= 4) {
                cycle = 1;
                switchMode('long');
            } else {
                cycle += 1;
                switchMode('break');
            }
        } else {
            switchMode('focus');
        }
    }

    function startTimer() {
        if (intervalId !== null) {
            return;
        }

        startButton.disabled = true;
        pauseButton.disabled = false;
        intervalId = window.setInterval(() => {
            remaining -= 1;

            if (remaining <= 0) {
                stopTimer();
                advanceMode();
                return;
            }

            render();
        }, 1000);
    }

    document.querySelectorAll('[data-focus-mode]').forEach((button) => {
        button.addEventListener('click', () => switchMode(button.dataset.focusMode));
    });

    startButton.addEventListener('click', startTimer);
    pauseButton.addEventListener('click', () => {
        stopTimer();
        startButton.textContent = 'Reprendre';
        startButton.disabled = false;
        pauseButton.disabled = true;
    });
    resetButton.addEventListener('click', () => {
        cycle = 1;
        switchMode('focus');
    });

    render();
}

initializeFocusTimer();

async function initializeDashboardWeather() {
    const panel = document.querySelector('[data-weather-panel]');

    if (!panel) {
        return;
    }

    const temperature = document.querySelector('#weatherTemperature');
    const description = document.querySelector('#weatherDescription');
    const icon = document.querySelector('#weatherIcon');

    try {
        const payload = await requestApi('/api/weather');
        const data = payload?.data;

        if (!data) {
            throw new Error('Réponse météo invalide.');
        }

        temperature.textContent = `${Math.round(data.temperature)}°C`;
        description.textContent = data.weather_code >= 80 ? 'Pluie probable' : data.weather_code >= 45 ? 'Temps nuageux' : 'Temps dégagé';
        icon.textContent = data.weather_code >= 80 ? '☂' : data.weather_code >= 45 ? '☁' : '☀';
    } catch (error) {
        temperature.textContent = 'Indisponible';
        description.textContent = 'Météo momentanément inaccessible';
        icon.textContent = '◌';
    }
}

initializeDashboardWeather();

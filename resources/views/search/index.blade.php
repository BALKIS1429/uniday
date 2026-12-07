@extends('layouts.app')

@section('title', 'Recherche | UniDay')

@section('content')
<section>
    <header class="page-header">
        <div>
            <p class="eyebrow mb-1">Navigation rapide</p>
            <h1 class="page-title">Recherche globale</h1>
            <p class="page-subtitle mt-1">Recherchez dans vos matières, devoirs, examens, chapitres et séances.</p>
        </div>
    </header>

    <form action="{{ route('search') }}" method="GET" class="card mb-6 p-4 sm:p-5">
        <label for="globalSearch" class="label">Votre recherche</label>
        <div class="flex flex-col gap-3 sm:flex-row">
            <input
                id="globalSearch"
                name="q"
                type="search"
                value="{{ $query }}"
                class="input flex-1"
                placeholder="Ex. mathématiques, examen, révision..."
                minlength="2"
                autofocus
            >
            <button type="submit" class="btn-primary">Rechercher</button>
        </div>
    </form>

    @if ($query === '')
        <div class="card empty-state h-64">
            <p class="empty-state-title">Commencez une recherche</p>
            <p class="empty-state-description">Saisissez au moins deux caractères pour parcourir tout votre espace académique.</p>
        </div>
    @else
        @php
            $hasResults = $subjects->isNotEmpty() || $tasks->isNotEmpty() || $exams->isNotEmpty() || $chapters->isNotEmpty() || $sessions->isNotEmpty();
        @endphp

        @if (! $hasResults)
            <div class="card empty-state h-64">
                <p class="empty-state-title">Aucun résultat</p>
                <p class="empty-state-description">Aucune donnée ne correspond à « {{ $query }} ».</p>
            </div>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                @foreach ([
                    'Matières' => [$subjects, 'subjects.page', 'name'],
                    'Devoirs' => [$tasks, 'tasks.page', 'title'],
                    'Examens' => [$exams, 'sos.page', 'exam_type'],
                    'Chapitres' => [$chapters, 'subjects.page', 'title'],
                    'Séances' => [$sessions, 'planner.page', 'title'],
                ] as $label => $section)
                    @php [$items, $routeName, $titleField] = $section; @endphp
                    @if ($items->isNotEmpty())
                        <section class="card">
                            <div class="card-header">
                                <h2 class="section-title">{{ $label }}</h2>
                            </div>
                            <div class="divide-y divide-border">
                                @foreach ($items as $item)
                                    <a href="{{ route($routeName) }}" class="block px-5 py-4 transition-colors hover:bg-surface-hover sm:px-6">
                                        <p class="font-semibold text-text">{{ $item->{$titleField} }}</p>
                                        @if (isset($item->subject))
                                            <p class="mt-1 text-xs text-text-muted">{{ $item->subject->name }}</p>
                                        @elseif (isset($item->subject_name))
                                            <p class="mt-1 text-xs text-text-muted">{{ $item->subject_name }}</p>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>
        @endif
    @endif
</section>
@endsection

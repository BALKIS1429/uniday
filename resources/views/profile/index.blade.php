@extends('layouts.app')

@section('title', 'Profil | UniDay')

@section('content')
<section class="profile-page">
    <header class="page-header">
        <div>
            <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Mon profil</p>
            <h1 class="page-title">Informations personnelles</h1>
            <p class="page-subtitle mt-1">Gérez vos informations de compte UniDay.</p>
        </div>
    </header>

    @if (session('status'))
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm" role="alert">
            <p class="font-medium mb-2">Veuillez corriger les erreurs suivantes :</p>
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('profile.update') }}" class="card p-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="profileName" class="label">Nom complet <span class="text-danger" aria-hidden="true">*</span></label>
                <input class="input @error('name') input-error @enderror"
                       id="profileName" name="name" type="text"
                       value="{{ old('name', $user->name) }}" required
                       aria-describedby="{{ $errors->has('name') ? 'name-error' : '' }}">
                @error('name')
                    <p id="name-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="profileEmail" class="label">Email <span class="text-danger" aria-hidden="true">*</span></label>
                <input class="input @error('email') input-error @enderror"
                       id="profileEmail" name="email" type="email"
                       value="{{ old('email', $user->email) }}" required
                       aria-describedby="{{ $errors->has('email') ? 'email-error' : '' }}">
                @error('email')
                    <p id="email-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            <div>
                <label for="profileUniversity" class="label">Université</label>
                <input class="input @error('university') input-error @enderror"
                       id="profileUniversity" name="university" type="text"
                       value="{{ old('university', $user->university) }}"
                       placeholder="Nom de votre université"
                       aria-describedby="{{ $errors->has('university') ? 'university-error' : '' }}">
                @error('university')
                    <p id="university-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="profileAcademicLevel" class="label">Niveau académique</label>
                <select class="input @error('academic_level') input-error @enderror"
                        id="profileAcademicLevel" name="academic_level"
                        aria-describedby="{{ $errors->has('academic_level') ? 'academic_level-error' : '' }}">
                    <option value="">Sélectionner votre niveau</option>
                    <option value="Licence 1" {{ old('academic_level', $user->academic_level) === 'Licence 1' ? 'selected' : '' }}>Licence 1</option>
                    <option value="Licence 2" {{ old('academic_level', $user->academic_level) === 'Licence 2' ? 'selected' : '' }}>Licence 2</option>
                    <option value="Licence 3" {{ old('academic_level', $user->academic_level) === 'Licence 3' ? 'selected' : '' }}>Licence 3</option>
                    <option value="Master 1" {{ old('academic_level', $user->academic_level) === 'Master 1' ? 'selected' : '' }}>Master 1</option>
                    <option value="Master 2" {{ old('academic_level', $user->academic_level) === 'Master 2' ? 'selected' : '' }}>Master 2</option>
                    <option value="Doctorat" {{ old('academic_level', $user->academic_level) === 'Doctorat' ? 'selected' : '' }}>Doctorat</option>
                </select>
                @error('academic_level')
                    <p id="academic_level-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="mt-8 pt-6 border-t border-border">
            <h3 class="text-lg font-semibold text-text mb-4">Votre activité</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <article class="stat-card p-4 text-center">
                    <div class="stat-icon bg-primary-light text-primary mx-auto mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <p class="text-2xl font-bold text-text">{{ $user->subjects()->count() }}</p>
                    <p class="stat-label">Matières</p>
                </article>
                <article class="stat-card p-4 text-center">
                    <div class="stat-icon bg-green-50 text-success mx-auto mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <p class="text-2xl font-bold text-text">{{ $user->tasks()->where('status', 'completed')->count() }}</p>
                    <p class="stat-label">Tâches terminées</p>
                </article>
                <article class="stat-card p-4 text-center">
                    <div class="stat-icon bg-cyan-50 text-accent mx-auto mb-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <p class="text-2xl font-bold text-text">{{ $user->studySessions()->where('status', 'completed')->count() }}</p>
                    <p class="stat-label">Séances réalisées</p>
                </article>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="submit" class="btn-primary">Enregistrer les modifications</button>
        </div>
    </form>
</section>
@endsection
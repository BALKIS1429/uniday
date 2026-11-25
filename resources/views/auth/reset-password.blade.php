@extends('layouts.app')

@section('title', 'Réinitialiser le mot de passe | UniDay')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-12 bg-background">
    <div class="w-full max-w-md">
        <!-- Brand -->
        <div class="text-center mb-8">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-text font-bold text-2xl" aria-label="UniDay Accueil">
                <div class="w-12 h-12 rounded-xl bg-primary flex items-center justify-center shadow-lg shadow-primary/25">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <span>UniDay</span>
            </a>
        </div>

        <!-- Card -->
        <div class="card p-8 sm:p-10">
            <div class="text-center mb-8">
                <p class="text-sm font-medium text-primary uppercase tracking-wider mb-2">Récupération de compte</p>
                <h1 class="text-2xl sm:text-3xl font-bold text-text">Réinitialiser le mot de passe</h1>
                <p class="text-text-muted mt-2">Définissez votre nouveau mot de passe ci-dessous.</p>
            </div>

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

            <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
                @csrf

                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div>
                    <label for="email" class="label">Adresse courriel <span class="text-danger" aria-hidden="true">*</span></label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') ?? $request->input('email') }}"
                        autocomplete="username email"
                        required
                        class="input @error('email') input-error @enderror"
                        placeholder="votre.email@universite.tn"
                        aria-describedby="{{ $errors->has('email') ? 'email-error' : '' }}"
                    >
                    @error('email')
                        <p id="email-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="label">Nouveau mot de passe <span class="text-danger" aria-hidden="true">*</span></label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        required
                        class="input @error('password') input-error @enderror"
                        placeholder="••••••••"
                        aria-describedby="{{ $errors->has('password') ? 'password-error' : '' }}"
                    >
                    @error('password')
                        <p id="password-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="label">Confirmer le mot de passe <span class="text-danger" aria-hidden="true">*</span></label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        required
                        class="input @error('password_confirmation') input-error @enderror"
                        placeholder="••••••••"
                        aria-describedby="{{ $errors->has('password_confirmation') ? 'password_confirmation-error' : '' }}"
                    >
                    @error('password_confirmation')
                        <p id="password_confirmation-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full mt-2">Réinitialiser le mot de passe</button>
            </form>

            <div class="mt-6 text-center">
                <a href="{{ route('login') }}" class="text-sm text-text-muted hover:text-text transition-colors">Retour à la connexion</a>
            </div>

            <div class="mt-4 text-center">
                <a href="{{ route('home') }}" class="text-sm text-text-muted hover:text-text transition-colors">Retour à l'accueil</a>
            </div>
        </div>

        <p class="text-center text-xs text-text-muted mt-6">En utilisant ce service, vous acceptez nos <a href="#" class="text-primary hover:underline">Conditions d'utilisation</a> et notre <a href="#" class="text-primary hover:underline">Politique de confidentialité</a>.</p>
    </div>
</div>
@endsection
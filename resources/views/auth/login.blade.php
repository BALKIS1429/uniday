@extends('layouts.guest')

@section('title', 'Connexion | UniDay')

@section('content')
<div class="auth-panel">
    <div class="mb-8">
        <p class="text-sm font-medium text-primary uppercase tracking-wider mb-2">Espace étudiant</p>
        <h1 class="auth-heading">Connexion</h1>
        <p class="auth-subheading">Connectez-vous pour retrouver et organiser vos matières.</p>
    </div>

    @if (session('status'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm" role="alert">
            <p class="font-medium mb-2">Veuillez corriger les erreurs suivantes :</p>
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="label">Adresse courriel <span class="text-danger" aria-hidden="true">*</span></label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                required
                autofocus
                class="input @error('email') input-error @enderror"
                placeholder="votre.email@universite.tn"
            >
            @error('email')
                <p class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between mb-2">
                <label for="password" class="label mb-0">Mot de passe <span class="text-danger" aria-hidden="true">*</span></label>
                <a href="{{ route('password.request') }}" class="text-sm text-primary hover:text-primary-dark font-medium">Mot de passe oublié ?</a>
            </div>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
                class="input @error('password') input-error @enderror"
                placeholder="••••••••"
            >
            @error('password')
                <p class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center">
            <input type="checkbox" id="remember" name="remember" value="1" class="h-4 w-4 rounded border-border text-primary focus:ring-primary/20 accent-primary">
            <label for="remember" class="ml-3 text-sm text-text-secondary cursor-pointer">Se souvenir de moi</label>
        </div>

        <button type="submit" class="btn-primary w-full">Se connecter</button>
    </form>

    <div class="auth-divider">ou</div>

    <div class="text-center">
        <p class="text-text-secondary mb-3">Pas encore de compte ?</p>
        <a href="{{ route('register') }}" class="btn-secondary w-full">Créer un compte</a>
    </div>

    <p class="mt-6 text-center text-xs text-text-muted">
        En vous connectant, vous acceptez nos
        <a href="#" class="text-primary hover:underline">Conditions d'utilisation</a>
        et notre
        <a href="#" class="text-primary hover:underline">Politique de confidentialité</a>.
    </p>
</div>
@endsection
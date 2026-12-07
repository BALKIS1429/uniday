@extends('layouts.guest')

@section('title', 'Réinitialiser le mot de passe | UniDay')

@section('content')
<div class="auth-panel">
    <div class="mb-8">
        <p class="eyebrow mb-2">Récupération de compte</p>
        <h1 class="auth-heading">Nouveau mot de passe</h1>
        <p class="auth-subheading">Choisissez un nouveau mot de passe pour sécuriser votre compte.</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mb-6" role="alert">
            <p class="font-semibold">Veuillez corriger les erreurs suivantes :</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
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
                autofocus
                class="input @error('email') input-error @enderror"
                placeholder="votre.email@universite.tn"
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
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
            >
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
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
            >
            @error('password_confirmation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn-primary w-full">Réinitialiser le mot de passe</button>
    </form>

    <div class="auth-divider">ou</div>

    <a href="{{ route('login') }}" class="btn-outline w-full">Retour à la connexion</a>
</div>
@endsection

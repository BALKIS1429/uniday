@extends('layouts.guest')

@section('title', 'Mot de passe oublié | UniDay')

@section('content')
<div class="auth-panel">
    <div class="mb-8">
        <p class="eyebrow mb-2">Récupération de compte</p>
        <h1 class="auth-heading">Mot de passe oublié</h1>
        <p class="auth-subheading">Entrez votre adresse courriel pour recevoir un lien de réinitialisation.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success mb-6" role="status">{{ session('status') }}</div>
    @endif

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

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="label">Adresse courriel <span class="text-danger" aria-hidden="true">*</span></label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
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

        <button type="submit" class="btn-primary w-full">Envoyer le lien de réinitialisation</button>
    </form>

    <div class="auth-divider">ou</div>

    <a href="{{ route('login') }}" class="btn-outline w-full">Retour à la connexion</a>
</div>
@endsection

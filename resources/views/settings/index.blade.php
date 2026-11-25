@extends('layouts.app')

@section('title', 'Paramètres | UniDay')

@section('content')
<section class="settings-page">
    <header class="page-header">
        <div>
            <p class="text-sm font-medium text-primary uppercase tracking-wider mb-1">Configuration</p>
            <h1 class="page-title">Paramètres</h1>
            <p class="page-subtitle mt-1">Personnalisez votre expérience et sécurisez votre compte UniDay.</p>
        </div>
        <a href="{{ route('profile') }}" class="btn-outline btn-sm">Voir mon profil</a>
    </header>

    @if (session('status'))
        <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm" role="alert">
            <p class="font-semibold mb-2">Veuillez corriger les erreurs suivantes :</p>
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <!-- Password -->
        <section class="card">
            <div class="card-header">
                <div class="flex items-start gap-4">
                    <div class="stat-icon bg-primary-light text-primary shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-text">Mot de passe</h3>
                        <p class="text-text-secondary text-sm mt-0.5">Modifiez votre mot de passe pour sécuriser votre compte.</p>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.password') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label class="label" for="currentPassword">Mot de passe actuel <span class="text-danger" aria-hidden="true">*</span></label>
                        <input class="input @error('current_password') input-error @enderror"
                               id="currentPassword" name="current_password" type="password" required autocomplete="current-password"
                               aria-describedby="{{ $errors->has('current_password') ? 'current_password-error' : '' }}">
                        @error('current_password')
                            <p id="current_password-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="label" for="newPassword">Nouveau mot de passe <span class="text-danger" aria-hidden="true">*</span></label>
                        <input class="input @error('password') input-error @enderror"
                               id="newPassword" name="password" type="password" required autocomplete="new-password"
                               aria-describedby="{{ $errors->has('password') ? 'password-error' : '' }}">
                        @error('password')
                            <p id="password-error" class="mt-1.5 text-sm text-danger" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="label" for="newPasswordConfirmation">Confirmer le mot de passe <span class="text-danger" aria-hidden="true">*</span></label>
                        <input class="input" id="newPasswordConfirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                    </div>

                    <button class="btn-primary w-full" type="submit">Mettre à jour le mot de passe</button>
                </form>
            </div>
        </section>

        <!-- Notifications -->
        <section class="card">
            <div class="card-header">
                <div class="flex items-start gap-4">
                    <div class="stat-icon bg-cyan-50 text-accent shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-text">Notifications</h3>
                        <p class="text-text-secondary text-sm mt-0.5">Choisissez les rappels que vous souhaitez recevoir.</p>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.notifications') }}">
                    @csrf

                    <input type="hidden" name="notifications_enabled" value="0">
                    <div class="mb-4">
                        <label class="settings-toggle cursor-pointer">
                            <span class="flex items-center justify-between w-full px-4 py-3 rounded-xl bg-primary-light">
                                <span>
                                    <span class="block text-sm font-semibold text-primary">Activer les notifications</span>
                                    <span class="block text-xs text-primary/70">Interrupteur général de tous les rappels.</span>
                                </span>
                                <input type="checkbox" name="notifications_enabled" value="1" class="h-5 w-5 rounded accent-primary" @checked($notificationSetting->notifications_enabled)>
                            </span>
                        </label>
                    </div>

                    <div class="space-y-3 mb-6">
                        @foreach ([
                            'exam_reminder' => ['Rappels d\'examens', 'Ne ratez plus aucune échéance importante.'],
                            'assignment_reminder' => ['Rappels de devoirs', 'Soyez alerté avant chaque date limite.'],
                            'overdue_reminder' => ['Devoirs en retard', 'Un rappel pour rattraper ce qui est en retard.'],
                            'study_session_reminder' => ['Séances d\'études', 'Recevez un rappel avant vos séances planifiées.'],
                            'daily_planning_reminder' => ['Planning quotidien', 'Un résumé de votre journée chaque matin.'],
                        ] as $field => [$title, $description])
                            <input type="hidden" name="{{ $field }}" value="0">
                            <label class="settings-toggle cursor-pointer">
                                <span class="flex items-center justify-between w-full px-4 py-3 rounded-xl border border-border hover:bg-surface-hover transition-colors">
                                    <span>
                                        <span class="block text-sm font-medium text-text">{{ $title }}</span>
                                        <span class="mt-0.5 block text-xs text-text-muted">{{ $description }}</span>
                                    </span>
                                    <input type="checkbox" id="{{ $field }}" name="{{ $field }}" value="1" class="h-5 w-5 rounded border-border text-primary focus:ring-primary/20" @checked($notificationSetting->{$field})>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <button class="btn-primary w-full" type="submit">Enregistrer les préférences</button>
                </form>
            </div>
        </section>
    </div>
</section>
@endsection
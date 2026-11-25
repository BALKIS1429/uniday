<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#111a33">
    <title>@yield('title', 'Connexion | UniDay')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="auth-page">
    <div class="auth-shell">
        <aside class="auth-aside">
            <a href="{{ route('home') }}" class="auth-aside-brand" aria-label="UniDay, accueil">
                <span class="sidebar-brand-mark">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </span>
                <span class="sidebar-brand-text">
                    <strong>UniDay</strong>
                    <span>Student planner</span>
                </span>
            </a>

            <div class="auth-aside-content">
                <span class="auth-badge">Votre réussite, organisée</span>
                <h2 class="mt-6">Moins de chaos.<br>Plus de résultats.</h2>
                <p>Centralisez vos matières, devoirs, examens et révisions dans un espace pensé pour les étudiants.</p>

                <ul class="auth-feature-list">
                    <li>
                        <span>✓</span>
                        <span>Un planning intelligent qui s'adapte à vos disponibilités.</span>
                    </li>
                    <li>
                        <span>✓</span>
                        <span>Un suivi clair de chaque devoir et de chaque chapitre.</span>
                    </li>
                    <li>
                        <span>✓</span>
                        <span>Des outils de concentration et de motivation intégrés.</span>
                    </li>
                </ul>
            </div>

            <p class="auth-aside-foot">© {{ date('Y') }} UniDay — Conçu pour les étudiants.</p>
        </aside>

        <main class="auth-main">
            <div class="auth-card">
                <a href="{{ route('home') }}" class="auth-mobile-brand" aria-label="UniDay, accueil">
                    <span class="sidebar-brand-mark">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </span>
                    <span class="text-xl font-bold tracking-tight text-text">UniDay</span>
                </a>

                @yield('content')

                <p class="mt-6 text-center text-xs text-text-muted">
                    <a href="{{ route('home') }}" class="font-medium text-text-secondary transition-colors hover:text-text">Retour à l'accueil</a>
                </p>
            </div>
        </main>
    </div>
    @stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#111a33">
    <title>@yield('title', 'UniDay - Smart Student Planner')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-background font-sans antialiased">
    @auth
        <a href="#main-content" class="skip-link">Aller au contenu principal</a>

        <div class="app-shell">
            <aside id="sidebar" class="sidebar" aria-label="Navigation principale">
                <a href="{{ route('dashboard') }}" class="sidebar-brand" aria-label="UniDay, accueil">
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

                <nav class="sidebar-nav" aria-label="Navigation principale">
                    <p class="nav-section-label">Pilotage</p>

                    <a href="{{ route('dashboard') }}"
                       class="sidebar-link {{ request()->routeIs('dashboard') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Tableau de bord</span>
                    </a>

                    <a href="{{ route('progress.page') }}"
                       class="sidebar-link {{ request()->routeIs('progress.page') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('progress.page')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span>Progression</span>
                    </a>

                    <p class="nav-section-label">Organisation</p>

                    <a href="{{ route('subjects.page') }}"
                       class="sidebar-link {{ request()->routeIs('subjects.page') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('subjects.page')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                        <span>Matières</span>
                    </a>

                    <a href="{{ route('tasks.page') }}"
                       class="sidebar-link {{ request()->routeIs('tasks.page') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('tasks.page')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                        <span>Devoirs</span>
                    </a>

                    <a href="{{ route('planner.page') }}"
                       class="sidebar-link {{ request()->routeIs('planner.page') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('planner.page')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Planning</span>
                    </a>

                    <p class="nav-section-label">Booste ta réussite</p>

                    <a href="{{ route('sos.page') }}"
                       class="sidebar-link {{ request()->routeIs('sos.page') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('sos.page')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span>SOS Exam</span>
                    </a>

                    <a href="{{ route('focus.page') }}"
                       class="sidebar-link {{ request()->routeIs('focus.page') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('focus.page')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Focus Mode</span>
                    </a>

                    <a href="{{ route('challenges.page') }}"
                       class="sidebar-link {{ request()->routeIs('challenges.page') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('challenges.page')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>Challenges</span>
                    </a>
                </nav>

                <div class="sidebar-footer">
                    <div class="sidebar-user">
                        <span class="avatar">
                            {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="min-w-0">
                            <span class="sidebar-user-name block">{{ auth()->user()->name }}</span>
                            <span class="sidebar-user-role block">{{ auth()->user()->university ?: 'Étudiant UniDay' }}</span>
                        </span>
                    </div>

                    <a href="{{ route('profile') }}"
                       class="sidebar-link {{ request()->routeIs('profile') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('profile')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>Profil</span>
                    </a>

                    <a href="{{ route('settings') }}"
                       class="sidebar-link {{ request()->routeIs('settings') ? 'sidebar-link-active' : '' }}"
                       @if (request()->routeIs('settings')) aria-current="page" @endif>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Paramètres</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="sidebar-link sidebar-link-danger w-full text-left">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Déconnexion</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div id="sidebarBackdrop" class="sidebar-backdrop" aria-hidden="true"></div>

            <div class="app-main">
                <header class="topbar">
                    <div class="topbar-inner">
                        <div class="flex min-w-0 items-center gap-3">
                            <button type="button" id="menuButton" class="icon-button lg:hidden" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="sidebar">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>

                            <div class="min-w-0">
                                <p class="topbar-title truncate">Espace étudiant</p>
                                <p class="hidden text-xs text-text-muted sm:block">
                                    {{ now()->locale('fr')->isoFormat('dddd D MMMM YYYY') }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('search') }}" class="topbar-action" aria-label="Recherche globale">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.35-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </a>

                            <a href="{{ route('tasks.page') }}" class="btn-primary btn-sm hidden sm:inline-flex">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Nouveau devoir
                            </a>

                            <a href="{{ route('settings') }}" class="topbar-action relative" aria-label="Préférences de notifications">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </a>

                            <div class="relative">
                                <button type="button" id="userMenuButton" class="flex items-center gap-2 rounded-xl p-1.5 transition-colors hover:bg-surface-hover" aria-label="Menu utilisateur" aria-expanded="false" aria-haspopup="true">
                                    <span class="avatar">
                                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                                    </span>
                                    <span class="hidden max-w-[130px] truncate text-sm font-semibold text-text sm:block">{{ auth()->user()->name }}</span>
                                    <svg class="hidden h-4 w-4 text-text-muted sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div id="userMenu" class="dropdown hidden" role="menu" aria-orientation="vertical">
                                    <div class="border-b border-border px-4 pb-3 pt-2">
                                        <p class="truncate text-sm font-semibold text-text">{{ auth()->user()->name }}</p>
                                        <p class="truncate text-xs text-text-muted">{{ auth()->user()->email }}</p>
                                    </div>
                                    <a href="{{ route('profile') }}" class="dropdown-item" role="menuitem">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        Mon profil
                                    </a>
                                    <a href="{{ route('settings') }}" class="dropdown-item" role="menuitem">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        </svg>
                                        Paramètres
                                    </a>
                                    <hr class="my-1 border-border">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger" role="menuitem">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                            </svg>
                                            Déconnexion
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main id="main-content">
                    <div class="content-container">
                        @yield('content')
                    </div>
                </main>
            </div>
        </div>
    @else
        @yield('content')
    @endauth

    <div id="toastContainer" class="fixed bottom-4 right-4 z-[90] flex flex-col gap-2" aria-live="polite" aria-label="Notifications"></div>

    @stack('modals')
    @stack('scripts')
</body>
</html>

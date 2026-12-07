@extends('layouts.app')

@section('title', 'UniDay - Smart Student Planner')

@section('content')
    <!-- Guest Landing Page -->
    <div class="min-h-screen flex flex-col">
        <!-- Navigation Bar (minimal) -->
        <header class="landing-nav">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <a href="/" class="flex items-center gap-2.5" aria-label="UniDay Accueil">
                        <div class="w-9 h-9 rounded-xl bg-primary flex items-center justify-center shadow-glow">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <span class="text-xl font-bold tracking-tight text-text">UniDay</span>
                    </a>
                    <div class="hidden md:flex items-center gap-6">
                        <a href="#features" class="text-sm font-semibold text-text-secondary hover:text-text transition-colors">Fonctionnalités</a>
                        <a href="#how-it-works" class="text-sm font-semibold text-text-secondary hover:text-text transition-colors">Comment ça marche</a>
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-text-secondary hover:text-text transition-colors">Connexion</a>
                        <a href="{{ route('register') }}" class="btn-primary btn-sm">Commencer gratuitement</a>
                    </div>
                    <a href="{{ route('register') }}" class="btn-primary btn-sm md:hidden">S'inscrire</a>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <main class="flex-1 flex flex-col">
            <section class="relative pt-32 pb-20 sm:pt-48 sm:pb-28 px-4 sm:px-6 lg:px-8 overflow-hidden">
                <div class="hero-glow -top-10 left-1/4 h-96 w-96 opacity-70" aria-hidden="true"></div>
                <div class="hero-glow top-24 right-10 h-72 w-72 opacity-50" aria-hidden="true"></div>
                <div class="max-w-7xl mx-auto relative">
                    <div class="text-center max-w-4xl mx-auto animate-in">
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-primary-light text-primary text-sm font-medium mb-6 animate-in stagger-1">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-primary"></span>
                            </span>
                            Nouveau : Mode Focus & Défis quotidiens
                        </div>

                        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold text-text leading-tight mb-6 animate-in stagger-2">
                            Organisez vos études, <br class="hidden sm:block"> <span class="text-gradient">étape par étape</span>.
                        </h1>

                        <p class="text-lg sm:text-xl text-text-secondary max-w-2xl mx-auto mb-10 animate-in stagger-3">
                            UniDay centralise vos matières, devoirs, examens et révisions dans un seul espace intelligent.
                            Fini le chaos, place à la réussite.
                        </p>

                        <div class="flex flex-col sm:flex-row items-center justify-center gap-4 animate-in stagger-4">
                            <a href="{{ route('register') }}" class="btn-primary btn-lg w-full sm:w-auto">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                                Créer mon espace étudiant
                            </a>
                            <a href="#features" class="btn-outline btn-lg w-full sm:w-auto">Découvrir les fonctionnalités</a>
                        </div>

                        <p class="mt-6 text-sm text-text-muted animate-in stagger-5">
                            Aucun engagement • Pas de carte bancaire • Annulation en un clic
                        </p>
                    </div>

                    <!-- Dashboard Preview -->
                    <div class="mt-16 animate-in stagger-5">
                        <div class="relative">
                            <!-- Floating cards effect -->
                            <div class="absolute -top-24 -right-8 w-72 h-72 bg-gradient-to-br from-primary/10 to-accent/10 rounded-3xl blur-3xl" aria-hidden="true"></div>
                            <div class="absolute -bottom-20 -left-8 w-72 h-72 bg-gradient-to-br from-secondary/10 to-primary/10 rounded-3xl blur-3xl" aria-hidden="true"></div>

                            <div class="relative bg-surface border border-border rounded-2xl shadow-xl overflow-hidden">
                                <div class="bg-surface-hover border-b border-border px-4 py-3 flex items-center gap-2">
                                    <div class="flex gap-1.5">
                                        <div class="w-3 h-3 rounded-full bg-red-400"></div>
                                        <div class="w-3 h-3 rounded-full bg-yellow-400"></div>
                                        <div class="w-3 h-3 rounded-full bg-green-400"></div>
                                    </div>
                                    <div class="flex-1 text-center text-sm text-text-muted font-mono">dashboard.uniday.app</div>
                                </div>
                                <div class="p-6 lg:p-8">
                                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                                        <!-- Stat Cards Preview -->
                                        <div class="bg-background border border-border rounded-xl p-5">
                                            <div class="flex items-center justify-between mb-3">
                                                <span class="text-xs text-text-muted uppercase tracking-wider">Matières</span>
                                                <div class="w-10 h-10 rounded-xl bg-primary-light flex items-center justify-center">
                                                    <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                                                </div>
                                            </div>
                                            <p class="text-3xl font-bold text-text">6</p>
                                        </div>
                                        <div class="bg-background border border-border rounded-xl p-5">
                                            <div class="flex items-center justify-between mb-3">
                                                <span class="text-xs text-text-muted uppercase tracking-wider">À faire</span>
                                                <div class="w-10 h-10 rounded-xl bg-yellow-50 flex items-center justify-center">
                                                    <svg class="w-5 h-5 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                                                </div>
                                            </div>
                                            <p class="text-3xl font-bold text-text">3</p>
                                        </div>
                                        <div class="bg-background border border-border rounded-xl p-5">
                                            <div class="flex items-center justify-between mb-3">
                                                <span class="text-xs text-text-muted uppercase tracking-wider">Progression</span>
                                                <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center">
                                                    <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                                </div>
                                            </div>
                                            <p class="text-3xl font-bold text-text">78%</p>
                                        </div>
                                    </div>

                                    <!-- Task List Preview -->
                                    <div class="mt-6 space-y-3">
                                        <div class="flex items-center justify-between p-4 bg-background border border-border rounded-xl">
                                            <div class="flex items-center gap-3">
                                                <div class="w-2 h-2 rounded-full bg-warning"></div>
                                                <div>
                                                    <p class="font-medium text-text">Révision Chapitre 3 - Algorithmique</p>
                                                    <p class="text-sm text-text-muted">Informatique • Demain 14:00</p>
                                                </div>
                                            </div>
                                            <span class="badge badge-warning">Urgent</span>
                                        </div>
                                        <div class="flex items-center justify-between p-4 bg-background border border-border rounded-xl">
                                            <div class="flex items-center gap-3">
                                                <div class="w-2 h-2 rounded-full bg-primary"></div>
                                                <div>
                                                    <p class="font-medium text-text">Devoir Maison - Calcul Intégral</p>
                                                    <p class="text-sm text-text-muted">Mathématiques • Dans 3 jours</p>
                                                </div>
                                            </div>
                                            <span class="badge badge-primary">En cours</span>
                                        </div>
                                        <div class="flex items-center justify-between p-4 bg-background border border-border rounded-xl opacity-60">
                                            <div class="flex items-center gap-3">
                                                <div class="w-2 h-2 rounded-full bg-success"></div>
                                                <div>
                                                    <p class="font-medium text-text">Fiches de révision - Physique Quantique</p>
                                                    <p class="text-sm text-text-muted">Physique • Terminé</p>
                                                </div>
                                            </div>
                                            <span class="badge badge-success">Terminé</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Trust Indicators -->
            <section class="py-12 px-4 sm:px-6 lg:px-8 border-t border-border bg-surface/50">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-wrap items-center justify-center gap-8 text-text-muted text-sm font-medium">
                        <span>Déjà utilisé par</span>
                        <span class="font-bold text-text">2 000+</span>
                        <span>étudiants</span>
                        <span class="w-px h-6 bg-border mx-2"></span>
                        <span>98%</span>
                        <span>de satisfaction</span>
                        <span class="w-px h-6 bg-border mx-2"></span>
                        <span>Gratuit pour les étudiants</span>
                    </div>
                </div>
            </section>

            <!-- Features Section -->
            <section id="features" class="py-20 sm:py-28 px-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto">
                    <div class="text-center max-w-3xl mx-auto mb-16 animate-in">
                        <p class="eyebrow mb-3">Fonctionnalités</p>
                        <h2 class="text-3xl sm:text-4xl font-bold text-text mb-4">Tout ce qu'il vous faut pour réussir</h2>
                        <p class="text-lg text-text-secondary">Des outils pensés par des étudiants, pour des étudiants.</p>
                    </div>

                    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Feature 1 -->
                        <article class="card p-6 transition duration-300 hover:-translate-y-1 hover:shadow-card-hover animate-in stagger-1">
                            <div class="w-12 h-12 rounded-xl bg-primary-light text-primary flex items-center justify-center mb-4">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">Gestion des matières</h3>
                            <p class="text-text-secondary">Organisez vos cours par matière, ajoutez des chapitres, suivez votre progression par module avec des codes couleurs personnalisés.</p>
                        </article>

                        <!-- Feature 2 -->
                        <article class="card p-6 transition duration-300 hover:-translate-y-1 hover:shadow-card-hover animate-in stagger-2">
                            <div class="w-12 h-12 rounded-xl bg-yellow-50 text-warning flex items-center justify-center mb-4">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">Suivi des devoirs</h3>
                            <p class="text-text-secondary">Créez, organisez et priorisez vos devoirs. Dates d'échéance, statuts, rappels automatiques — ne ratez plus aucune deadline.</p>
                        </article>

                        <!-- Feature 3 -->
                        <article class="card p-6 transition duration-300 hover:-translate-y-1 hover:shadow-card-hover animate-in stagger-3">
                            <div class="w-12 h-12 rounded-xl bg-cyan-50 text-accent flex items-center justify-center mb-4">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">Planning intelligent</h3>
                            <p class="text-text-secondary">Visualisez votre semaine, planifiez vos séances de révision, synchronisez avec votre calendrier. Vue jour/semaine/mois.</p>
                        </article>

                        <!-- Feature 4 -->
                        <article class="card p-6 transition duration-300 hover:-translate-y-1 hover:shadow-card-hover animate-in stagger-4">
                            <div class="w-12 h-12 rounded-xl bg-red-50 text-danger flex items-center justify-center mb-4">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">SOS Examens</h3>
                            <p class="text-text-secondary">Mode révision intensive : compte à rebours, fiches de révision, sujets types, gestion du stress. Tout pour être prêt le jour J.</p>
                        </article>

                        <!-- Feature 5 -->
                        <article class="card p-6 transition duration-300 hover:-translate-y-1 hover:shadow-card-hover animate-in stagger-5">
                            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center mb-4">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">Focus Mode (Pomodoro)</h3>
                            <p class="text-text-secondary">Minuteur Pomodoro personnalisable, sons d'ambiance, bloqueurs de distraction, statistiques de productivité. Entrez dans le flow.</p>
                        </article>

                        <!-- Feature 6 -->
                        <article class="card p-6 transition duration-300 hover:-translate-y-1 hover:shadow-card-hover animate-in stagger-6">
                            <div class="w-12 h-12 rounded-xl bg-pink-50 text-secondary flex items-center justify-center mb-4">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">Défis & Gamification</h3>
                            <p class="text-text-secondary">Défis quotidiens, hebdomadaires, badges, séries, classements. Transformez vos révisions en jeu et restez motivé.</p>
                        </article>
                    </div>
                </div>
            </section>

            <!-- How It Works -->
            <section id="how-it-works" class="py-20 sm:py-28 px-4 sm:px-6 lg:px-8 bg-surface">
                <div class="max-w-7xl mx-auto">
                    <div class="text-center max-w-3xl mx-auto mb-16 animate-in">
                        <p class="eyebrow mb-3">Comment ça marche</p>
                        <h2 class="text-3xl sm:text-4xl font-bold text-text mb-4">Prêt en 3 minutes</h2>
                        <p class="text-lg text-text-secondary">Aucune configuration complexe. Inscrivez-vous, ajoutez vos matières, commencez à organiser.</p>
                    </div>

                    <div class="grid md:grid-cols-3 gap-8">
                        <!-- Step 1 -->
                        <div class="relative text-center animate-in stagger-1">
                            <div class="absolute left-1/2 top-10 -translate-x-1/2 w-px h-[calc(100%-20px)] bg-border" aria-hidden="true" style="z-index: -1;"></div>
                            <div class="w-20 h-20 rounded-2xl bg-primary flex items-center justify-center mx-auto mb-6 shadow-glow">
                                <span class="text-2xl font-bold text-white">1</span>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">Créez votre compte</h3>
                            <p class="text-text-secondary">Inscrivez-vous en 30 secondes avec votre email. Pas de carte bancaire, pas d'engagement.</p>
                        </div>

                        <!-- Step 2 -->
                        <div class="relative text-center animate-in stagger-2">
                            <div class="absolute left-1/2 top-10 -translate-x-1/2 w-px h-[calc(100%-20px)] bg-border" aria-hidden="true" style="z-index: -1;"></div>
                            <div class="w-20 h-20 rounded-2xl bg-primary flex items-center justify-center mx-auto mb-6 shadow-glow">
                                <span class="text-2xl font-bold text-white">2</span>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">Ajoutez vos matières</h3>
                            <p class="text-text-secondary">Créez vos matières, leurs chapitres, définissez vos objectifs. Importez depuis un fichier si vous voulez.</p>
                        </div>

                        <!-- Step 3 -->
                        <div class="relative text-center animate-in stagger-3">
                            <div class="w-20 h-20 rounded-2xl bg-primary flex items-center justify-center mx-auto mb-6 shadow-glow">
                                <span class="text-2xl font-bold text-white">3</span>
                            </div>
                            <h3 class="text-lg font-semibold text-text mb-2">Organisez & réussissez</h3>
                            <p class="text-text-secondary">Ajoutez vos devoirs, planifiez vos révisions, lancez le mode focus. Votre réussite commence maintenant.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CTA Section -->
            <section class="py-20 sm:py-28 px-4 sm:px-6 lg:px-8">
                <div class="max-w-4xl mx-auto text-center animate-in">
                    <div class="bg-primary rounded-3xl p-8 sm:p-12 lg:p-16 relative overflow-hidden">
                        <div class="absolute -top-10 -right-10 w-40 h-40 bg-white/10 rounded-full blur-3xl" aria-hidden="true"></div>
                        <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-secondary/20 rounded-full blur-3xl" aria-hidden="true"></div>

                        <div class="relative z-10">
                            <h2 class="text-3xl sm:text-4xl font-bold text-white mb-4">Prêt à organiser vos études ?</h2>
                            <p class="text-white/80 text-lg mb-8 max-w-2xl mx-auto">Rejoignez des milliers d'étudiants qui ont déjà simplifié leur vie universitaire avec UniDay.</p>
                            <a href="{{ route('register') }}" class="btn-lg bg-white text-primary hover:bg-slate-100 px-8 py-3.5 shadow-lg shadow-black/10">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                                Commencer gratuitement
                            </a>
                            <p class="mt-4 text-sm text-white/70">Aucune carte bancaire requise • Inscription en 30 secondes</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Footer -->
            <footer class="py-12 px-4 sm:px-6 lg:px-8 border-t border-border bg-surface">
                <div class="max-w-7xl mx-auto">
                    <div class="grid md:grid-cols-4 gap-8 mb-8">
                        <div class="md:col-span-2">
                            <a href="/" class="flex items-center gap-2 mb-4" aria-label="UniDay Accueil">
                                <div class="w-9 h-9 rounded-xl bg-primary flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                </div>
                                <span class="text-xl font-bold text-text">UniDay</span>
                            </a>
                            <p class="text-text-muted max-w-xs">L'assistant intelligent pour étudiants qui veulent réussir sans s'épuiser.</p>
                        </div>
                        <div>
                            <h4 class="font-semibold text-text mb-4">Produit</h4>
                            <ul class="space-y-2 text-text-muted text-sm">
                                <li><a href="#features" class="hover:text-text transition-colors">Fonctionnalités</a></li>
                                <li><a href="#how-it-works" class="hover:text-text transition-colors">Comment ça marche</a></li>
                                <li><a href="{{ route('register') }}" class="hover:text-text transition-colors">Tarifs</a></li>
                                <li><a href="#" class="hover:text-text transition-colors">Changelog</a></li>
                            </ul>
                        </div>
                        <div>
                            <h4 class="font-semibold text-text mb-4">Support</h4>
                            <ul class="space-y-2 text-text-muted text-sm">
                                <li><a href="#" class="hover:text-text transition-colors">Centre d'aide</a></li>
                                <li><a href="#" class="hover:text-text transition-colors">Contact</a></li>
                                <li><a href="#" class="hover:text-text transition-colors">Communauté</a></li>
                                <li><a href="#" class="hover:text-text transition-colors">Signaler un bug</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="flex flex-col md:flex-row items-center justify-between gap-4 pt-8 border-t border-border">
                        <p class="text-sm text-text-muted">© {{ date('Y') }} UniDay. Tous droits réservés.</p>
                        <div class="flex items-center gap-6 text-sm text-text-muted">
                            <a href="#" class="hover:text-text transition-colors">Confidentialité</a>
                            <a href="#" class="hover:text-text transition-colors">Conditions</a>
                            <a href="#" class="hover:text-text transition-colors">Cookies</a>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>
@endsection
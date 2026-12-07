<?php

use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\SessionAuthController;
use App\Http\Controllers\ChallengesPageController;
use App\Http\Controllers\DashboardPageController;
use App\Http\Controllers\FocusPageController;
use App\Http\Controllers\ProfilePageController;
use App\Http\Controllers\ProgressPageController;
use App\Http\Controllers\SearchPageController;
use App\Http\Controllers\SettingsPageController;
use App\Http\Controllers\SosExamPageController;
use App\Http\Controllers\StudyPlannerPageController;
use App\Http\Controllers\SubjectPageController;
use App\Http\Controllers\TaskPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionAuthController::class, 'create'])->name('login');
    Route::post('/login', [SessionAuthController::class, 'store'])
        ->middleware('throttle:web-login')
        ->name('login.store');
    Route::get('/register', [SessionAuthController::class, 'createRegistration'])->name('register');
    Route::post('/register', [SessionAuthController::class, 'register'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    // Password reset routes
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');
});

Route::post('/logout', [SessionAuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/dashboard', [DashboardPageController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::get('/subjects', [SubjectPageController::class, 'index'])
    ->middleware('auth')
    ->name('subjects.page');

Route::get('/tasks', [TaskPageController::class, 'index'])
    ->middleware('auth')
    ->name('tasks.page');

Route::get('/planner', [StudyPlannerPageController::class, 'index'])
    ->middleware('auth')
    ->name('planner.page');

Route::get('/sos-exam', [SosExamPageController::class, 'index'])
    ->middleware('auth')
    ->name('sos.page');

Route::get('/focus', [FocusPageController::class, 'index'])
    ->middleware('auth')
    ->name('focus.page');

Route::get('/challenges', [ChallengesPageController::class, 'index'])
    ->middleware('auth')
    ->name('challenges.page');

Route::get('/progress', [ProgressPageController::class, 'index'])
    ->middleware('auth')
    ->name('progress.page');

Route::get('/profile', [ProfilePageController::class, 'index'])
    ->middleware('auth')
    ->name('profile');

Route::post('/profile', [ProfilePageController::class, 'update'])
    ->middleware('auth')
    ->name('profile.update');

Route::get('/settings', [SettingsPageController::class, 'index'])
    ->middleware('auth')
    ->name('settings');
Route::get('/search', [SearchPageController::class, 'index'])
    ->middleware('auth')
    ->name('search');

Route::post('/settings/password', [SettingsPageController::class, 'changePassword'])
    ->middleware('auth')
    ->name('settings.password');

Route::post('/settings/notifications', [SettingsPageController::class, 'updateNotifications'])
    ->middleware('auth')
    ->name('settings.notifications');

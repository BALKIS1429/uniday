<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\DailyTaskController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\GlobalSearchController;
use App\Http\Controllers\Api\NotificationSettingController;
use App\Http\Controllers\Api\StudyAvailabilityController;
use App\Http\Controllers\Api\StudyPlanController;
use App\Http\Controllers\Api\StudySessionController;
use App\Http\Controllers\Api\StudyStatisticController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register'])
    ->middleware('throttle:6,1');
Route::post('login', [AuthController::class, 'login'])
    ->middleware('throttle:web-login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);
    Route::apiResource('subjects', SubjectController::class);
    Route::apiResource('chapters', ChapterController::class);
    Route::apiResource('exams', ExamController::class);
    Route::apiResource('study-availabilities', StudyAvailabilityController::class);
    Route::apiResource('tasks', TaskController::class);
    Route::apiResource('study-sessions', StudySessionController::class);
    Route::post('study-sessions/{study_session}/postpone', [StudySessionController::class, 'postpone']);
    Route::post('study-plans/generate', [StudyPlanController::class, 'generate']);
    Route::post('study-plans/reorganize', [StudyPlanController::class, 'reorganize']);
    Route::apiResource('daily-tasks', DailyTaskController::class);
    Route::apiResource('study-statistics', StudyStatisticController::class);
    Route::get('notification-settings', [NotificationSettingController::class, 'show']);
    Route::put('notification-settings', [NotificationSettingController::class, 'update']);
    Route::delete('notification-settings', [NotificationSettingController::class, 'destroy']);
    Route::get('weather', [WeatherController::class, 'show']);
    Route::get('search', [GlobalSearchController::class, 'index']);
});

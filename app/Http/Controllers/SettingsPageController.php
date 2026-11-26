<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SettingsPageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notificationSetting = $user->notificationSetting;

        if ($notificationSetting === null) {
            $notificationSetting = $user->notificationSetting()->create([
                'exam_reminder' => true,
                'assignment_reminder' => true,
                'overdue_reminder' => true,
                'study_session_reminder' => true,
                'daily_planning_reminder' => true,
                'notifications_enabled' => true,
            ]);
        }

        return view('settings.index', [
            'user' => $user,
            'notificationSetting' => $notificationSetting,
        ]);
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Le mot de passe actuel est obligatoire.',
            'password.required' => 'Le nouveau mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'password.different' => 'Le nouveau mot de passe doit différer de l’ancien.',
        ]);

        if (! Hash::check($validated['current_password'], $request->user()->password)) {
            return back()->withErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);
        }

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Votre mot de passe a été modifié.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $user = $request->user();

        $notificationSetting = $user->notificationSetting;
        if ($notificationSetting === null) {
            $notificationSetting = $user->notificationSetting()->create([]);
            $notificationSetting->refresh();
        }

        $validated = $request->validate([
            'notifications_enabled' => 'sometimes|boolean',
            'exam_reminder' => 'sometimes|boolean',
            'assignment_reminder' => 'sometimes|boolean',
            'overdue_reminder' => 'sometimes|boolean',
            'study_session_reminder' => 'sometimes|boolean',
            'daily_planning_reminder' => 'sometimes|boolean',
        ]);

        $notificationSetting->update($validated);

        return back()->with('status', 'Vos préférences de notifications ont été mises à jour.');
    }
}

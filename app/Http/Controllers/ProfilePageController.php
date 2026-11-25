<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfilePageController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('profile.index', [
            'user' => $user,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'university' => ['sometimes', 'nullable', 'string', 'max:255'],
            'academic_level' => ['sometimes', 'nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'email.required' => 'L’adresse courriel est obligatoire.',
            'email.email' => 'L’adresse courriel doit être valide.',
            'email.unique' => 'Cette adresse courriel est déjà utilisée.',
        ]);

        $user->update($validated);

        return back()->with('status', 'Votre profil a été mis à jour.');
    }
}

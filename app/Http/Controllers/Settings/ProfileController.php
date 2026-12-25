<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => false,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());
        $request->user()->save();

        return to_route('profile.edit')->with('success', 'Perfil atualizado com sucesso.');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasRole('Admin')) {
            $totalAdmins = User::query()
                ->whereHas('roles', fn ($q) => $q->where('name', 'Admin'))
                ->count();

            if ($totalAdmins <= 1) {
                return back()->with('error', 'Não é possível excluir sua conta porque você é o único administrador supremo (Admin) do sistema.');
            }
        }

        if ($user->sessoesCaixa()->exists()) {
            return back()->with('error', 'Não é possível excluir sua conta pois existem sessões de caixa vinculadas ao seu histórico.');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Profil utilisateur — accessible à tout compte connecté, quel que soit son guard
 * (web, admin, dg, drh, sg, ct, dfc, dsar, dtl, cpm, dpse, inspecteur, magasinier, comptable, cellule, ...).
 * Chaque utilisateur peut modifier SON propre compte : nom, email, téléphone et mot de passe.
 * La création de comptes reste réservée à l'Admin général (Admin > Utilisateurs).
 */
class ProfileController extends Controller
{
    /** Trouve l'utilisateur connecté sur n'importe quel guard de session. */
    private function currentUser(): ?User
    {
        if ($u = auth()->user()) {
            return $u;
        }
        $guards = ['web', 'admin', 'dg', 'drh', 'sg', 'ct', 'dfc', 'dsar', 'dtl', 'cpm', 'dpse', 'inspecteur', 'magasinier', 'comptable', 'cellule', 'controle'];
        foreach ($guards as $g) {
            if (Auth::guard($g)->check()) {
                return Auth::guard($g)->user();
            }
        }
        return null;
    }

    public function show()
    {
        $user = $this->currentUser();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Veuillez vous connecter pour accéder à votre compte.');
        }

        return view('auth.profile', [
            'user' => $user,
            'guard' => collect(['web','admin','dg','drh','sg','ct','dfc','dsar','dtl','cpm','dpse','inspecteur','magasinier','comptable','cellule','controle'])
                ->first(fn ($g) => Auth::guard($g)->check() && Auth::guard($g)->user()->getAuthIdentifier() === $user->getAuthIdentifier()) ?? 'web',
        ]);
    }

    public function update(Request $request)
    {
        $user = $this->currentUser();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Utilisateur non connecté.'], 401);
        }

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email,'.$user->id,
            'phone'    => 'nullable|string|max:20',
        ]);

        $user->name  = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->save();

        // Changement de mot de passe optionnel
        if ($request->filled('new_password')) {
            $request->validate([
                'current_password' => 'required|string',
                'new_password'     => 'required|string|min:8|confirmed',
            ]);
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);
            }
            $user->password = Hash::make($request->new_password);
            $user->save();
        }

        Log::info('Profil utilisateur mis à jour', ['user_id' => $user->id, 'email' => $user->email]);

        return back()->with('success', 'Votre profil a été mis à jour avec succès.');
    }
}
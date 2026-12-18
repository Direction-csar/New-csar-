<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Vérifier si l'utilisateur est authentifié
        if (!Auth::guard('admin')->check()) {
            Log::warning('Tentative d\'accès Admin sans authentification', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'timestamp' => Carbon::now()
            ]);
            
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('admin.login')->with('error', 'Vous devez être connecté pour accéder à cette page.');
        }

        $user = Auth::guard('admin')->user();

        // Vérifier si l'utilisateur a un rôle autorisé (admin ou rôle workflow)
        $allowedRoles = ['admin', 'super_admin', 'signataire', 'scanneur', 'dg', 'directeur_general', 'sim_admin', 'assistant_dg'];
        if (!in_array($user->role, $allowedRoles)) {
            Log::warning('Tentative d\'accès interface admin/DSAR avec un rôle non autorisé', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_role' => $user->role,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'timestamp' => Carbon::now()
            ]);
            
            return redirect()->to('/')->with('error', 'Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        }

        // Vérifier si le compte admin est actif
        if (!$user->is_active) {
            Log::warning('Tentative d\'accès Admin avec un compte inactif', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'ip' => $request->ip(),
                'timestamp' => Carbon::now()
            ]);
            
            Auth::guard('admin')->logout();
            return redirect()->route('admin.login')->with('error', 'Votre compte a été désactivé.');
        }

        // L'administrateur SIM n'accède qu'au module SIM (et à sa session / 2FA).
        if ($user->role === 'sim_admin' && !$this->isSimRoute($request)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Accès réservé au module SIM.'], 403);
            }
            return redirect()->route('admin.sim.dashboard');
        }

        // Définir le guard par défaut pour cette requête
        Auth::shouldUse('admin');

        // Log de l'accès autorisé
        Log::info('Accès Admin autorisé', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'ip' => $request->ip(),
            'url' => $request->fullUrl(),
            'timestamp' => Carbon::now()
        ]);

        // Mettre à jour la dernière activité
        $user->update(['last_activity' => Carbon::now()]);

        return $next($request);
    }

    private function isSimRoute(Request $request): bool
    {
        $name = (string) $request->route()?->getName();

        foreach (['admin.sim.', 'admin.sim-reports.', 'admin.2fa.', 'admin.logout', 'admin.notifications.api.'] as $prefix) {
            if (str_starts_with($name, $prefix)) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class AboutController extends Controller
{
    /**
     * Afficher la page À propos publique
     */
    public function index()
    {
        try {
            // Récupérer les statistiques depuis la nouvelle table chiffres_cles
            $stats = $this->getPublicStats();

            Log::info('Accès à la page À propos publique', [
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);

            return view('public.about.index', compact('stats'));

        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement de la page À propos publique', [
                'error' => $e->getMessage(),
                'ip' => request()->ip()
            ]);

            // En cas d'erreur, utiliser des données par défaut
            $stats = $this->getDefaultStats();
            return view('public.about.index', compact('stats'));
        }
    }

    /**
     * API pour récupérer les statistiques publiques
     */
    public function getStats()
    {
        try {
            $stats = $this->getPublicStats();
            return response()->json($stats);

        } catch (\Exception $e) {
            Log::error('Erreur API statistiques publiques', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la récupération des statistiques'
            ], 500);
        }
    }

    /**
     * Récupérer les statistiques publiques depuis la table chiffres_cles
     * (valeurs par défaut officielles si une ligne est absente)
     */
    private function getPublicStats()
    {
        try {
            // PERF: cache stats to avoid repeated DB/schema work on every request
            return Cache::remember('public_about_stats_v2', now()->addMinutes(10), function () {
                if (!Schema::hasTable('chiffres_cles')) {
                    Log::warning("Table chiffres_cles n'existe pas, utilisation des données par défaut");
                    return $this->getDefaultStats();
                }

                try {
                    $chiffresCles = \App\Models\ChiffreCle::safeGetActifs()->keyBy('titre');
                } catch (\Exception $e) {
                    Log::warning('Erreur lors de la récupération des chiffres clés, utilisation des données par défaut', [
                        'error' => $e->getMessage()
                    ]);
                    return $this->getDefaultStats();
                }

                $stats = $this->getDefaultStats();
                $titles = [
                    'agents' => ['Agents mobilisés', 'Agents recensés'],
                    'entrepots' => ['Magasins de stockage', 'Entrepôts de stockage'],
                    'capacite_tonnes' => ['Capacité en tonnes', 'Capacité de stockage'],
                    'regions' => ['Régions couvertes'],
                    'inspections' => ['Inspections régionales'],
                    'marches' => ['Marchés suivis par le SIM'],
                    'produits' => ['Produits surveillés par le SIM'],
                    'annees_experience' => ["Années d'expertise", "Années d'expérience", 'Années d’expertise'],
                    'demandes_traitees' => ['Demandes traitées'],
                    'taux_satisfaction' => ['Taux de satisfaction'],
                ];
                foreach ($titles as $key => $candidates) {
                    foreach ($candidates as $title) {
                        $valeur = trim((string) ($chiffresCles->get($title)->valeur ?? ''));
                        if ($valeur !== '' && $valeur !== '0') {
                            $stats[$key]['value'] = $valeur;
                            break;
                        }
                    }
                }

                return $stats;
            });
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des chiffres clés', [
                'error' => $e->getMessage()
            ]);
            return $this->getDefaultStats();
        }
    }

    /**
     * Chiffres clés officiels par défaut
     */
    private function getDefaultStats()
    {
        return [
            'agents' => ['value' => '0', 'icon' => 'fas fa-users', 'description' => 'Agents recensés', 'color' => '#22c55e'],
            'entrepots' => ['value' => '71', 'icon' => 'fas fa-warehouse', 'description' => 'Magasins de stockage', 'color' => '#3b82f6'],
            'capacite_tonnes' => ['value' => '0', 'icon' => 'fas fa-weight-hanging', 'description' => 'Capacité (tonnes)', 'color' => '#f59e0b'],
            'regions' => ['value' => '14', 'icon' => 'fas fa-map-marker-alt', 'description' => 'Nombre de régions', 'color' => '#8b5cf6'],
            'inspections' => ['value' => '14', 'icon' => 'fas fa-map-marked-alt', 'description' => 'Inspections régionales', 'color' => '#3b82f6'],
            'marches' => ['value' => '90', 'icon' => 'fas fa-store', 'description' => 'Marchés suivis par le SIM', 'color' => '#f59e0b'],
            'produits' => ['value' => '50+', 'icon' => 'fas fa-seedling', 'description' => 'Produits surveillés par le SIM', 'color' => '#8b5cf6'],
            'annees_experience' => ['value' => '50+', 'icon' => 'fas fa-calendar-alt', 'description' => "Années d'expertise", 'color' => '#06b6d4'],
            'demandes_traitees' => ['value' => '0', 'icon' => 'fas fa-chart-bar', 'description' => 'Demandes traitées', 'color' => '#ef4444'],
            'taux_satisfaction' => ['value' => '0', 'icon' => 'fas fa-star', 'description' => 'Taux de satisfaction', 'color' => '#10b981'],
        ];
    }
}

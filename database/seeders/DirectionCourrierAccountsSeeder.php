<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Comptes de connexion des destinataires du courrier (fiche de circulation).
 *
 * - Directions : un portail dédié chacune (/sg, /ct, /dfc, /dsar).
 * - Cellules, agence et organes : portail partagé /cellule, chaque compte
 *   est rattaché à SON code (users.courrier_code).
 * - Inspections régionales : portail /inspecteur, un compte par région.
 *
 * Idempotent et NON destructif : un compte existant n'est jamais réactivé
 * ni changé de rôle, et son mot de passe n'est jamais écrasé. On complète
 * seulement le rattachement (courrier_code) quand il est vide.
 */
class DirectionCourrierAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['role' => 'sg',   'email' => 'sg@csar.sn',   'name' => 'Secrétaire Général'],
            ['role' => 'ct',   'email' => 'ct@csar.sn',   'name' => 'Conseiller Technique'],
            ['role' => 'dfc',  'email' => 'dfc@csar.sn',  'name' => 'Direction Administrative et Financière'],
            ['role' => 'dsar', 'email' => 'dsar@csar.sn', 'name' => 'Direction de la Sécurité Alimentaire et de la Résilience'],
            ['role' => 'dtc',  'email' => 'dtc@csar.sn',  'name' => 'Direction Technique et Commercial'],
        ];

        $cellules = [
            ['code' => 'AC', 'email' => 'ac@csar.sn', 'name' => 'Agence Comptable'],
            ['code' => 'CCG', 'email' => 'ccg@csar.sn', 'name' => 'Cellule de Contrôle de Gestion'],
            ['code' => 'CI', 'email' => 'ci@csar.sn', 'name' => 'Cellule Informatique'],
            ['code' => 'CAI', 'email' => 'cai@csar.sn', 'name' => "Cellule de l'Audit Interne"],
            ['code' => 'CT/COM', 'email' => 'ctcom@csar.sn', 'name' => 'Chef de Cellule Communication'],
            ['code' => 'CT/J', 'email' => 'ctj@csar.sn', 'name' => 'Chef de Cellule Juridique'],
            ['code' => 'PCA', 'email' => 'pca@csar.sn', 'name' => "Présidente du Conseil d'Administration"],
            ['code' => 'DELEGUE_PERSONNEL', 'email' => 'delegue.personnel@csar.sn', 'name' => 'Délégué du personnel'],
            ['code' => 'SYNDICAT', 'email' => 'syndicat@csar.sn', 'name' => 'Syndicat'],
            ['code' => 'BUREAU_COURRIER', 'email' => 'bureau.courrier@csar.sn', 'name' => 'Bureau courrier'],
        ];
        foreach ($cellules as $cellule) {
            $accounts[] = ['role' => 'cellule', 'email' => $cellule['email'], 'name' => $cellule['name'], 'courrier_code' => $cellule['code']];
        }

        $regions = [
            'IR/DK' => 'Dakar', 'IR/TH' => 'Thiès', 'IR/FK' => 'Fatick', 'IR/KL' => 'Kaolack',
            'IR/KF' => 'Kaffrine', 'IR/TB' => 'Tambacounda', 'IR/KD' => 'Kolda', 'IR/KG' => 'Kédougou',
            'IR/ZG' => 'Ziguinchor', 'IR/LG' => 'Louga', 'IR/SL' => 'Saint-Louis', 'IR/MT' => 'Matam',
            'IR/SD' => 'Sédhiou', 'IR/DL' => 'Diourbel',
        ];
        foreach ($regions as $code => $region) {
            $slug = strtolower(str_replace('IR/', 'ir.', $code));
            $accounts[] = ['role' => 'inspecteur', 'email' => "{$slug}@csar.sn", 'name' => "Inspecteur régional — {$region}", 'courrier_code' => $code, 'generated_name' => true];
        }

        foreach ($accounts as $account) {
            $user = User::where('email', $account['email'])->first();

            if ($user) {
                $changes = [];
                if (!empty($account['courrier_code']) && empty($user->courrier_code)) {
                    $user->courrier_code = $account['courrier_code'];
                    $changes[] = 'rattachement complété';
                }
                // Nom généré par ce seeder (comptes régionaux) : on le garde aligné sur la région
                if (!empty($account['generated_name']) && str_starts_with((string) $user->name, 'Inspecteur régional — ') && $user->name !== $account['name']) {
                    $user->name = $account['name'];
                    $changes[] = 'nom corrigé';
                }
                if ($changes) {
                    $user->save();
                }

                $note = $user->role === $account['role'] ? '' : " ⚠ rôle actuel « {$user->role} » (attendu « {$account['role']} »), laissé inchangé";
                $this->command->info("{$account['email']} : existant" . ($changes ? ' (' . implode(', ', $changes) . ')' : '') . $note);
                continue;
            }

            $user = new User([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make('Csar2026!'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $user->role = $account['role'];
            if (isset($account['courrier_code'])) {
                $user->courrier_code = $account['courrier_code'];
            }
            $user->save();
            $this->command->info("{$account['email']} : créé (mot de passe initial : Csar2026!)");
        }
    }
}

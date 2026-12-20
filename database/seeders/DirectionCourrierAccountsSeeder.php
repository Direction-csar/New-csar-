<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Comptes de connexion des directions destinataires du courrier.
 * Chaque direction a SON portail (/sg, /ct, /dfc, /dsar) pour accuser
 * réception, traiter et clôturer les courriers que le DG lui transmet.
 *
 * Idempotent : n'écrase jamais le mot de passe d'un compte existant.
 */
class DirectionCourrierAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['role' => 'sg',   'email' => 'sg@csar.sn',   'name' => 'Secrétariat Général'],
            ['role' => 'ct',   'email' => 'ct@csar.sn',   'name' => 'Contrôle Technique'],
            ['role' => 'dfc',  'email' => 'dfc@csar.sn',  'name' => 'Direction Financière et Comptable'],
            ['role' => 'dsar', 'email' => 'dsar@csar.sn', 'name' => 'Direction Sécurité Alimentaire et Résilience'],
        ];

        // Cellules et organes destinataires du courrier (portail partagé /cellule,
        // chaque compte est rattaché à SON code de la fiche de circulation)
        $cellules = [
            ['code' => 'CPM', 'email' => 'cpm@csar.sn', 'name' => 'Cellule Passation des Marches'],
            ['code' => 'CEPSE', 'email' => 'cepse@csar.sn', 'name' => 'CEPSE'],
            ['code' => 'AC', 'email' => 'ac@csar.sn', 'name' => 'Agence Comptable'],
            ['code' => 'CCG', 'email' => 'ccg@csar.sn', 'name' => 'Controle de Gestion'],
            ['code' => 'CI', 'email' => 'ci@csar.sn', 'name' => 'Cellule Informatique'],
            ['code' => 'CT/COM', 'email' => 'ctcom@csar.sn', 'name' => 'Communication'],
            ['code' => 'COOP_PARTENARIAT', 'email' => 'partenariat@csar.sn', 'name' => 'Cooperation et Partenariats'],
            ['code' => 'COURRIER_ARCHIVES', 'email' => 'courrier@csar.sn', 'name' => 'Courrier - Archives et Documentation'],
            ['code' => 'AUDIT_INTERNE', 'email' => 'audit@csar.sn', 'name' => 'Cellule Audit Interne'],
            ['code' => 'PCA', 'email' => 'pca@csar.sn', 'name' => 'Presidente du Conseil d Administration'],
        ];
        foreach ($cellules as $cellule) {
            $accounts[] = ['role' => 'cellule', 'email' => $cellule['email'], 'name' => $cellule['name'], 'courrier_code' => $cellule['code']];
        }

        // Inspections régionales : un compte par région (portail /inspecteur)
        $regions = [
            'IR/DK' => 'Dakar', 'IR/TH' => 'Thiès', 'IR/FK' => 'Fatick', 'IR/KL' => 'Kaolack',
            'IR/KF' => 'Kaffrine', 'IR/TB' => 'Tambacounda', 'IR/KD' => 'Kédougou', 'IR/KG' => 'Kolda',
            'IR/ZG' => 'Ziguinchor', 'IR/LG' => 'Louga', 'IR/SL' => 'Saint-Louis', 'IR/MT' => 'Matam',
            'IR/SD' => 'Sédhiou', 'IR/DL' => 'Diourbel',
        ];
        foreach ($regions as $code => $region) {
            $slug = strtolower(str_replace('IR/', 'ir.', $code));
            $accounts[] = ['role' => 'inspecteur', 'email' => "{$slug}@csar.sn", 'name' => "Inspecteur régional — {$region}", 'courrier_code' => $code];
        }

        foreach ($accounts as $account) {
            $user = User::where('email', $account['email'])->first();
            if ($user) {
                // Compte existant : on s'assure juste du rôle et de l'activation
                $user->role = $account['role'];
                $user->is_active = true;
                if (isset($account['courrier_code'])) {
                    $user->courrier_code = $account['courrier_code'];
                }
                $user->save();
                $this->command->info("{$account['email']} : existant (rôle vérifié)");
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

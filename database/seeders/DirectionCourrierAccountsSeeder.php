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

        foreach ($accounts as $account) {
            $user = User::where('email', $account['email'])->first();
            if ($user) {
                // Compte existant : on s'assure juste du rôle et de l'activation
                $user->role = $account['role'];
                $user->is_active = true;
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
            $user->save();
            $this->command->info("{$account['email']} : créé (mot de passe initial : Csar2026!)");
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\PublicDocument;
use Illuminate\Database\Seeder;

/**
 * Publie les rapports officiels du CSAR dans l'espace documentaire public
 * (/ressources). Les fichiers PDF sont versionnés dans public/rapport/ et
 * déployés avec git ; ce seeder est idempotent (updateOrCreate sur le titre).
 */
class PublicDocumentsSeeder extends Seeder
{
    public function run(): void
    {
        $documents = [
            [
                'title' => 'CSAR 2024-2026 — Une nouvelle dynamique au service de la sécurité alimentaire, de la résilience et de la souveraineté alimentaire',
                'description' => 'Rapport officiel du Commissariat à la Sécurité Alimentaire et à la Résilience couvrant la période 2024-2026.',
                'type' => 'rapport',
                'file_path' => 'public/rapport/CSAR_2024-2026.pdf',
                'file_name' => 'CSAR_2024-2026.pdf',
            ],
            [
                'title' => 'Rapport Annuel CSAR 2024',
                'description' => 'Rapport annuel d\'activités du CSAR pour l\'année 2024.',
                'type' => 'rapport',
                'file_path' => 'public/rapport/Rapport Annuel CSAR2024 VF.pdf',
                'file_name' => 'Rapport Annuel CSAR2024 VF.pdf',
            ],
            [
                'title' => 'Bilan Social CSAR 2024',
                'description' => 'Bilan social du CSAR pour l\'année 2024.',
                'type' => 'rapport',
                'file_path' => 'public/rapport/BILAN SOCIAL CSAR2024 VF.pdf',
                'file_name' => 'BILAN SOCIAL CSAR2024 VF.pdf',
            ],
        ];

        foreach ($documents as $data) {
            $fullPath = base_path($data['file_path']);
            if (! file_exists($fullPath)) {
                $this->command?->warn("fichier absent, ignoré : {$data['file_path']}");
                continue;
            }

            PublicDocument::updateOrCreate(
                ['title' => $data['title']],
                [
                    'description' => $data['description'],
                    'type' => $data['type'],
                    'file_path' => $data['file_path'],
                    'file_name' => $data['file_name'],
                    'file_size' => filesize($fullPath),
                    'is_published' => true,
                    'published_at' => now(),
                ]
            );
            $this->command?->info("publié : {$data['file_name']}");
        }
    }
}

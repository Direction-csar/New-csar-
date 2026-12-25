<?php

namespace App\Console\Commands;

use App\Models\Archive;
use App\Models\ArchiveFolder;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Indexe les archives physiques déposées dans public/archives/{DIRECTION}.
 *
 * Structure attendue : un dossier par dossier/marché, contenant les pièces :
 *   public/archives/CPM/C_CSAR_021 Selection consultant Gestion 2024/contrat.pdf
 *
 * Pour chaque dossier : création d'un ArchiveFolder (référence + intitulé +
 * année extraits du nom). Pour chaque fichier : déplacement vers le stockage
 * privé (storage/app/public, servi par le contrôleur avec autorisation et
 * journal d'accès) et création de l'Archive correspondante.
 *
 * Idempotent : un fichier déjà indexé (même chemin d'origine enregistré dans
 * la description) est ignoré. Relançable sans risque après un ajout de fichiers.
 */
class ScanPhysicalArchives extends Command
{
    protected $signature = 'archives:scan
                            {direction? : Direction à scanner (CPM, DTL…). Toutes si omis}
                            {--dry-run : simulation sans écriture}
                            {--copy : copier les fichiers au lieu de les déplacer}';

    protected $description = 'Indexe les archives physiques (public/archives) dans le module d\'archives';

    private const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    public function handle(): int
    {
        $basePath = public_path('archives');
        if (!is_dir($basePath)) {
            $this->warn("Aucun dossier public/archives — rien à scanner.");
            return self::SUCCESS;
        }

        $directions = $this->argument('direction')
            ? [strtoupper($this->argument('direction'))]
            : collect(File::directories($basePath))->map(fn ($d) => basename($d))->all();

        $dryRun = (bool) $this->option('dry-run');
        $copyMode = (bool) $this->option('copy');
        $creator = User::where('role', 'admin')->first() ?? User::first();

        $totalDossiers = 0;
        $totalFichiers = 0;
        $ignores = 0;

        foreach ($directions as $direction) {
            $directionPath = $basePath . DIRECTORY_SEPARATOR . $direction;
            if (!is_dir($directionPath)) {
                $this->warn("{$direction} : dossier introuvable, ignoré.");
                continue;
            }

            $this->info("=== {$direction} ===");

            foreach (File::directories($directionPath) as $dossierPath) {
                $dossierName = basename($dossierPath);
                [$reference, $title, $annee] = $this->parseDossierName($dossierName);

                $files = collect(File::files($dossierPath))
                    ->filter(fn ($f) => in_array(strtolower($f->getExtension()), self::ALLOWED_EXTENSIONS, true));

                if ($files->isEmpty()) {
                    continue;
                }

                // Déjà indexé ? on vérifie si au moins un fichier du dossier est en base
                $alreadyIndexed = Archive::withTrashed()
                    ->where('direction', $direction)
                    ->where('description', 'like', '%source:' . $dossierName . '%')
                    ->exists();

                if ($dryRun) {
                    $this->line("  [simulation] {$dossierName} → {$files->count()} fichier(s)" . ($alreadyIndexed ? ' (déjà indexé)' : ''));
                    $totalDossiers++;
                    $totalFichiers += $files->count();
                    continue;
                }

                $folder = ArchiveFolder::firstOrCreate(
                    ['name' => $dossierName, 'direction' => $direction, 'parent_id' => null],
                    ['created_by' => $creator?->id]
                );

                $importes = 0;
                foreach ($files as $file) {
                    $originMarker = 'source:' . $dossierName . '/' . $file->getFilename();

                    // Idempotence : le même fichier d'origine n'est jamais importé deux fois
                    $exists = Archive::withTrashed()
                        ->where('direction', $direction)
                        ->where('description', 'like', '%' . $originMarker . '%')
                        ->exists();
                    if ($exists) {
                        $ignores++;
                        continue;
                    }

                    $safeName = Str::slug(pathinfo($file->getFilename(), PATHINFO_FILENAME)) . '.' . strtolower($file->getExtension());
                    $storagePath = 'archives/' . strtolower($direction) . '/' . Str::slug($dossierName) . '/' . $safeName;

                    // Évite l'écrasement si deux fichiers produisent le même slug
                    $n = 1;
                    $finalPath = $storagePath;
                    while (Storage::disk('public')->exists($finalPath)) {
                        $finalPath = preg_replace('/(\.[^.]+)$/', '-' . (++$n) . '$1', $storagePath);
                    }

                    // Métadonnées capturées AVANT tout déplacement du fichier
                    $originalName = $file->getFilename();
                    $originalSize = $file->getSize();

                    $contents = file_get_contents($file->getPathname());
                    Storage::disk('public')->put($finalPath, $contents);

                    // Vérification intégrité avant de retirer l'original
                    $copieOk = Storage::disk('public')->size($finalPath) === $originalSize;
                    if (!$copyMode && $copieOk) {
                        @unlink($file->getPathname());
                    }

                    $titreFichier = $this->prettyFileTitle($originalName);

                    Archive::create($this->archiveAttributes([
                        'title' => $titreFichier,
                        'description' => "Dossier {$reference} — {$title}\n({$originMarker})",
                        'direction' => $direction,
                        'folder_id' => $folder->id,
                        'annee' => $annee,
                        'file_path' => $finalPath,
                        'file_name' => $originalName,
                        'file_size' => $originalSize,
                        'mime_type' => $this->mimeType($file),
                        'created_by' => $creator?->id,
                    ], $originalName));
                    $importes++;
                }

                // Nettoyage : dossier physique vide après déplacement
                if (!$copyMode && count(File::files($dossierPath)) === 0 && count(File::directories($dossierPath)) === 0) {
                    @rmdir($dossierPath);
                }

                $this->line("  ✓ {$dossierName} : {$importes} importé(s)");
                $totalDossiers++;
                $totalFichiers += $importes;
            }

            // Fichiers isolés directement à la racine de la direction
            foreach (File::files($directionPath) as $file) {
                if (!in_array(strtolower($file->getExtension()), self::ALLOWED_EXTENSIONS, true)) {
                    continue;
                }
                if ($dryRun) {
                    $this->line("  [simulation] fichier racine : {$file->getFilename()}");
                    continue;
                }
                $originMarker = 'source:racine/' . $file->getFilename();
                $exists = Archive::withTrashed()
                    ->where('direction', $direction)
                    ->where('description', 'like', '%' . $originMarker . '%')
                    ->exists();
                if ($exists) {
                    $ignores++;
                    continue;
                }
                $originalName = $file->getFilename();
                $originalSize = $file->getSize();
                $originalMtime = $file->getMTime();
                $safeName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . strtolower($file->getExtension());
                $storagePath = 'archives/' . strtolower($direction) . '/' . $safeName;
                Storage::disk('public')->put($storagePath, file_get_contents($file->getPathname()));
                if (!$copyMode && Storage::disk('public')->size($storagePath) === $originalSize) {
                    @unlink($file->getPathname());
                }
                Archive::create($this->archiveAttributes([
                    'title' => $this->prettyFileTitle($originalName),
                    'description' => "Document isolé\n({$originMarker})",
                    'direction' => $direction,
                    'annee' => (int) date('Y', $originalMtime),
                    'file_path' => $storagePath,
                    'file_name' => $originalName,
                    'file_size' => $originalSize,
                    'mime_type' => $this->mimeType($file),
                    'created_by' => $creator?->id,
                ], $originalName));
                $totalFichiers++;
            }
        }

        $this->newLine();
        $this->info("Terminé : {$totalDossiers} dossier(s), {$totalFichiers} fichier(s) indexé(s), {$ignores} ignoré(s) (déjà en base).");
        if ($dryRun) {
            $this->comment('Mode simulation — aucune écriture effectuée.');
        }

        return self::SUCCESS;
    }

    /**
     * « C_CSAR_021 Selection dun consultant pour organigramme Gestion 2024 »
     *   → référence C_CSAR_021, titre « Sélection d'un consultant… », année 2024.
     */
    private function parseDossierName(string $name): array
    {
        $reference = null;
        $annee = (int) now()->year;
        $titre = $name;

        if (preg_match('/^([A-Z][_ ]?CSAR[_ ]?\d+)\s*/i', $name, $m)) {
            $reference = strtoupper(str_replace(' ', '_', trim($m[1])));
            $titre = trim(substr($name, strlen($m[0])));
        }
        if (preg_match('/(?:gestion\s+)?(20\d{2})\s*$/i', $titre, $m)) {
            $annee = (int) $m[1];
            $titre = trim(preg_replace('/\s*gestion\s+20\d{2}\s*$/i', '', $titre));
        }
        $titre = ucfirst(strtolower($titre ?: $name));

        return [$reference ?? 'SANS-REF', $titre, $annee];
    }

    /** « Bon_dengagement.pdf » → « Bon d'engagement » — titre lisible. */
    /**
     * Attributs d'insertion tolérants au schéma : la base de production
     * possède une colonne legacy « filename » (NOT NULL, sans défaut)
     * absente des migrations récentes. On la remplit quand elle existe.
     */
    private function archiveAttributes(array $attrs, string $originalName): array
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('archives', 'filename')) {
            $attrs['filename'] = $originalName;
        }
        return $attrs;
    }

    private function prettyFileTitle(string $filename): string
    {
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $base = str_replace(['_', '-'], ' ', $base);
        $base = preg_replace('/\s+/', ' ', trim($base));

        return ucfirst($base);
    }

    private function mimeType(\SplFileInfo $file): string
    {
        $ext = strtolower($file->getExtension());

        return match ($ext) {
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'application/octet-stream',
        };
    }
}

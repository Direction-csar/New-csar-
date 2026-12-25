<?php

namespace Tests\Feature;

use App\Models\Archive;
use App\Models\ArchiveFolder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScanPhysicalArchivesTest extends TestCase
{
    use RefreshDatabase;

    private string $testBase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->testBase = public_path('archives');
        File::ensureDirectoryExists($this->testBase . '/CPM/C_CSAR_021 Selection consultant Gestion 2024');
    }

    protected function tearDown(): void
    {
        // Nettoie uniquement ce que le test a créé
        File::deleteDirectory($this->testBase . '/CPM');
        parent::tearDown();
    }

    private function makeUser(): User
    {
        $user = User::create([
            'name' => 'Admin scan',
            'email' => 'scan' . substr(md5(uniqid()), 0, 6) . '@csar.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->role = 'admin';
        $user->save();
        return $user->refresh();
    }

    private function putFile(string $dossier, string $name, string $content = '%PDF-fake'): void
    {
        // Le dossier physique est supprimé après un scan qui l'a vidé — le recréer au besoin
        File::ensureDirectoryExists($this->testBase . '/CPM/' . $dossier);
        file_put_contents($this->testBase . '/CPM/' . $dossier . '/' . $name, $content);
    }

    public function test_scan_indexe_dossier_et_fichiers(): void
    {
        $this->makeUser();
        $dossier = 'C_CSAR_021 Selection consultant Gestion 2024';
        $this->putFile($dossier, 'contrat.pdf');
        $this->putFile($dossier, 'facture.pdf');

        $this->artisan('archives:scan', ['direction' => 'CPM'])->assertSuccessful();

        $this->assertSame(2, Archive::where('direction', 'CPM')->count());
        $folder = ArchiveFolder::where('direction', 'CPM')->first();
        $this->assertNotNull($folder);
        $this->assertSame($dossier, $folder->name);

        $archive = Archive::where('direction', 'CPM')->first();
        $this->assertSame(2024, $archive->annee);
        $this->assertSame('application/pdf', $archive->mime_type);
        $this->assertTrue(Storage::disk('public')->exists($archive->file_path));
    }

    public function test_scan_deplace_les_fichiers_hors_du_public(): void
    {
        $this->makeUser();
        $dossier = 'C_CSAR_021 Selection consultant Gestion 2024';
        $this->putFile($dossier, 'contrat.pdf');

        $this->artisan('archives:scan', ['direction' => 'CPM'])->assertSuccessful();

        // L'original n'est plus dans public/ (inaccessible sans autorisation)
        $this->assertFileDoesNotExist($this->testBase . '/CPM/' . $dossier . '/contrat.pdf');
    }

    public function test_scan_est_idempotent(): void
    {
        $this->makeUser();
        $dossier = 'C_CSAR_021 Selection consultant Gestion 2024';
        $this->putFile($dossier, 'contrat.pdf');

        $this->artisan('archives:scan', ['direction' => 'CPM'])->assertSuccessful();
        // Un deuxième passage ne duplique rien même si le fichier est remis
        $this->putFile($dossier, 'contrat.pdf');
        $this->artisan('archives:scan', ['direction' => 'CPM'])->assertSuccessful();

        $this->assertSame(1, Archive::where('direction', 'CPM')->count());
    }

    public function test_dry_run_necrit_rien(): void
    {
        $this->makeUser();
        $dossier = 'C_CSAR_021 Selection consultant Gestion 2024';
        $this->putFile($dossier, 'contrat.pdf');

        $this->artisan('archives:scan', ['direction' => 'CPM', '--dry-run' => true])->assertSuccessful();

        $this->assertSame(0, Archive::where('direction', 'CPM')->count());
        // Le fichier est toujours en place
        $this->assertFileExists($this->testBase . '/CPM/' . $dossier . '/contrat.pdf');
    }

    public function test_annee_extraite_du_nom_du_dossier(): void
    {
        $this->makeUser();
        File::ensureDirectoryExists($this->testBase . '/CPM/S_CSAR_009 Prestation Gestion 2023');
        $this->putFile('S_CSAR_009 Prestation Gestion 2023', 'rapport.pdf');

        $this->artisan('archives:scan', ['direction' => 'CPM'])->assertSuccessful();

        $archive = Archive::where('direction', 'CPM')->where('title', 'Rapport')->first();
        $this->assertNotNull($archive);
        $this->assertSame(2023, $archive->annee);
    }
}

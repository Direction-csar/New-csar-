<?php

namespace Tests\Feature;

use App\Models\Archive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Accès transversal du DG aux archives : lecture sur toutes les directions,
 * sans pouvoir de création, modification ou suppression. Les permissions
 * des autres acteurs ne changent pas.
 */
class DgArchivesAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?string $department = null): User
    {
        $user = User::create([
            'name' => 'Test '.$role.' '.substr(md5(uniqid()), 0, 4),
            'email' => $role.substr(md5(uniqid()), 0, 6).'@csar.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->role = $role;
        $user->department = $department;
        $user->save();
        return $user->refresh();
    }

    private function makeArchive(string $direction): Archive
    {
        return Archive::create([
            'title' => 'Document '.$direction,
            'direction' => $direction,
            'annee' => 2026,
            'file_path' => 'archives/'.strtolower($direction).'/doc.pdf',
            'file_name' => 'doc.pdf',
            'file_size' => 1024,
            'mime_type' => 'application/pdf',
            'created_by' => User::factory()->create()->id,
        ]);
    }

    public function test_dg_can_view_download_and_print_archives_of_every_direction(): void
    {
        $dg = $this->makeUser('dg');

        foreach (['CPM', 'DFC', 'DPSE', 'DRH', 'DTL', 'INSPECTEUR', 'COMPTABLE'] as $direction) {
            $archive = $this->makeArchive($direction);
            $this->assertTrue(Gate::forUser($dg)->allows('view', $archive), "DG devrait voir les archives {$direction}");
            $this->assertTrue(Gate::forUser($dg)->allows('download', $archive));
            $this->assertTrue(Gate::forUser($dg)->allows('print', $archive));
        }
    }

    public function test_dg_cannot_create_update_or_delete_archives(): void
    {
        $dg = $this->makeUser('dg');
        $archive = $this->makeArchive('DTL');

        $this->assertFalse(Gate::forUser($dg)->allows('create', Archive::class));
        $this->assertFalse(Gate::forUser($dg)->allows('update', $archive));
        $this->assertFalse(Gate::forUser($dg)->allows('delete', $archive));
    }

    public function test_direction_user_still_limited_to_own_direction(): void
    {
        $dtlUser = $this->makeUser('dtl');
        $ownArchive = $this->makeArchive('DTL');
        $otherArchive = $this->makeArchive('DRH');

        $this->assertTrue(Gate::forUser($dtlUser)->allows('view', $ownArchive));
        $this->assertFalse(Gate::forUser($dtlUser)->allows('view', $otherArchive));
        $this->assertFalse(Gate::forUser($dtlUser)->allows('download', $otherArchive));
    }

    public function test_dg_archives_index_requires_authentication(): void
    {
        $this->get('/dg/archives')->assertRedirect();
    }
}

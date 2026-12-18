<?php

namespace Tests\Feature;

use App\Models\PublicRequest;
use App\Models\User;
use App\Services\RequestWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Matrice de permissions Admin général / Assistant DG / DG.
 * Règle fondamentale : dès transmission à la Direction, admin et assistant
 * perdent tout pouvoir de rejet ou de modification de la décision.
 */
class RequestWorkflowRolesMatrixTest extends TestCase
{
    use RefreshDatabase;

    private function service(): RequestWorkflowService
    {
        return app(RequestWorkflowService::class);
    }

    private function makeUser(string $role): User
    {
        $user = User::create([
            'name' => 'Test '.$role.' '.substr(md5(uniqid()), 0, 4),
            'email' => $role.substr(md5(uniqid()), 0, 6).'@csar.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $user->role = $role;
        $user->save();
        return $user->refresh();
    }

    private function makeRequest(string $workflowStatus = 'soumise'): PublicRequest
    {
        return PublicRequest::create([
            'tracking_code' => 'CSAR-TEST'.strtoupper(substr(md5(uniqid()), 0, 8)),
            'type' => 'aide_alimentaire',
            'status' => 'pending',
            'workflow_status' => $workflowStatus,
            'full_name' => 'Demandeur Test',
            'phone' => '770000000',
            'email' => 'demandeur@test.sn',
            'region' => 'Dakar',
            'address' => 'Rue de test, Dakar',
            'description' => 'Description de test.',
            'request_date' => now()->toDateString(),
            'subject' => 'Test',
        ]);
    }

    public function test_assistant_dg_can_review_and_request_documents(): void
    {
        $assistant = $this->makeUser('assistant_dg');
        $demande = $this->makeRequest('soumise');

        $demande = $this->service()->advance($demande, 'en_revue', null, $assistant);
        $this->assertSame('en_revue', $demande->workflow_status);

        $demande = $this->service()->advance($demande, 'document_attente', null, $assistant, 'Pièce manquante');
        $this->assertSame('document_attente', $demande->workflow_status);
    }

    public function test_assistant_dg_can_reject_at_triage(): void
    {
        $assistant = $this->makeUser('assistant_dg');
        $demande = $this->makeRequest('en_revue');
        $demande = $this->service()->advance($demande, 'rejetee', null, $assistant, 'Irrecevable en triage');
        $this->assertSame('rejetee', $demande->workflow_status);
    }

    public function test_assistant_dg_cannot_reject_after_transmission(): void
    {
        $assistant = $this->makeUser('assistant_dg');
        $signee = $this->makeRequest('signee');
        $this->expectException(ValidationException::class);
        $this->service()->advance($signee, 'rejetee', null, $assistant, 'Tentative après transmission');
    }

    public function test_assistant_dg_cannot_sign_validate_or_approve(): void
    {
        $assistant = $this->makeUser('assistant_dg');

        foreach ([['en_revue', 'signee'], ['scannee', 'validee_dg'], ['validee_dg', 'approuvee']] as [$from, $to]) {
            $demande = $this->makeRequest($from);
            try {
                $this->service()->advance($demande, $to, null, $assistant);
                $this->fail("L'assistant ne devrait pas pouvoir passer de {$from} à {$to}");
            } catch (ValidationException $e) {
                $this->assertNotEmpty(collect($e->errors())->flatten()->first());
            }
        }
    }

    public function test_dg_can_request_additional_documents(): void
    {
        $dg = $this->makeUser('dg');
        $enRevue = $this->makeRequest('en_revue');
        $demande = $this->service()->advance($enRevue, 'document_attente', null, $dg, 'Compléments requis par la Direction');
        $this->assertSame('document_attente', $demande->workflow_status);
    }

    public function test_dg_keeps_decision_powers(): void
    {
        $dg = $this->makeUser('dg');
        $scannee = $this->makeRequest('scannee');
        $demande = $this->service()->advance($scannee, 'validee_dg', null, $dg);
        $this->assertSame('validee_dg', $demande->workflow_status);
        $demande = $this->service()->advance($demande, 'approuvee', null, $dg);
        $this->assertSame('approuvee', $demande->workflow_status);

        // le DG peut rejeter même après signature
        $signee = $this->makeRequest('signee');
        $rejetee = $this->service()->advance($signee, 'rejetee', null, $dg, 'Motif DG');
        $this->assertSame('rejetee', $rejetee->workflow_status);
    }

    public function test_admin_has_full_dg_powers(): void
    {
        $admin = $this->makeUser('admin');

        // signer (le document signé doit exister, règle métier inchangée)
        $enRevue = $this->makeRequest('en_revue');
        $enRevue->update(['dg_signature_file' => 'demandes/signatures/doc.pdf']);
        $demande = $this->service()->advance($enRevue, 'signee', null, $admin);
        $this->assertSame('signee', $demande->workflow_status);

        // valider puis approuver
        $scannee = $this->makeRequest('scannee');
        $demande = $this->service()->advance($scannee, 'validee_dg', null, $admin);
        $this->assertSame('validee_dg', $demande->workflow_status);
        $demande = $this->service()->advance($demande, 'approuvee', null, $admin);
        $this->assertSame('approuvee', $demande->workflow_status);

        // rejeter après transmission (prérogative DG)
        $signee = $this->makeRequest('signee');
        $rejetee = $this->service()->advance($signee, 'rejetee', null, $admin, 'Motif admin après transmission');
        $this->assertSame('rejetee', $rejetee->workflow_status);
    }

    public function test_super_admin_has_full_dg_powers(): void
    {
        $superAdmin = $this->makeUser('super_admin');
        $scannee = $this->makeRequest('scannee');
        $demande = $this->service()->advance($scannee, 'validee_dg', null, $superAdmin);
        $this->assertSame('validee_dg', $demande->workflow_status);
    }
}

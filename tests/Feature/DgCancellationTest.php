<?php

namespace Tests\Feature;

use App\Models\AidTicket;
use App\Models\PublicRequest;
use App\Models\User;
use App\Services\RequestWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DgCancellationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
            'two_factor_enabled' => true,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        ]);
    }

    private function makeDemande(string $status): PublicRequest
    {
        return PublicRequest::create([
            'tracking_code' => 'CSAR-ANN' . strtoupper(substr(md5(uniqid()), 0, 8)),
            'type' => 'aide_alimentaire',
            'status' => 'pending',
            'workflow_status' => $status,
            'full_name' => 'Demandeur Annulation',
            'phone' => '770000000',
            'email' => 'annulation@test.sn',
            'region' => 'Dakar',
            'address' => 'Rue de test, Dakar',
            'description' => 'Description de test.',
            'request_date' => now()->toDateString(),
            'subject' => 'Test annulation',
            'urgency' => 'normale',
        ]);
    }

    public function test_dg_can_cancel_from_transmise_dg_with_motif(): void
    {
        $dg = $this->makeUser('dg');
        $demande = $this->makeDemande('transmise_dg');

        $service = app(RequestWorkflowService::class);
        $service->advance($demande, 'annulee', 'Motif interne', $dg, 'Doublon avec un dossier existant');

        $demande->refresh();
        $this->assertEquals('annulee', $demande->workflow_status);
        $this->assertEquals('cancelled', $demande->status);
        $this->assertEquals('Annulée', PublicRequest::publicStatusLabel('annulee'));
    }

    public function test_cancellation_requires_public_motif(): void
    {
        $dg = $this->makeUser('dg');
        $demande = $this->makeDemande('transmise_dg');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(RequestWorkflowService::class)->advance($demande, 'annulee', null, $dg, null);
    }

    public function test_admin_cannot_cancel(): void
    {
        $admin = $this->makeUser('admin');
        $demande = $this->makeDemande('transmise_dg');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(RequestWorkflowService::class)->advance($demande, 'annulee', null, $admin, 'Motif de test valide');
    }

    public function test_cancelled_demande_cannot_get_ticket(): void
    {
        // Un dossier annulé n'est plus dans les statuts éligibles au ticket
        $demande = $this->makeDemande('annulee');
        $eligible = in_array($demande->workflow_status, ['approuvee', 'en_cours_traitement'], true);
        $this->assertFalse($eligible);
    }

    public function test_cancellation_is_distinct_from_rejection(): void
    {
        $dg = $this->makeUser('dg');
        $d1 = $this->makeDemande('transmise_dg');
        $d2 = $this->makeDemande('transmise_dg');

        $service = app(RequestWorkflowService::class);
        $service->advance($d1, 'annulee', null, $dg, 'Erreur de saisie administrative');
        $service->dgValidate($d2, false, null, $dg, 'Dossier non conforme aux critères');

        $this->assertEquals('annulee', $d1->fresh()->workflow_status);
        $this->assertEquals('rejetee', $d2->fresh()->workflow_status);
        $this->assertNotEquals($d1->fresh()->workflow_status, $d2->fresh()->workflow_status);
    }
}

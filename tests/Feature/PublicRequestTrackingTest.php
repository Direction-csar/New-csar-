<?php

namespace Tests\Feature;

use App\Models\PublicRequest;
use App\Services\RequestWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicRequestTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    private function dossier(string $state = 'soumise'): PublicRequest
    {
        return PublicRequest::create([
            'tracking_code' => PublicRequest::generateTrackingCode(), 'type' => 'aide_alimentaire',
            'full_name' => 'Fictif Audit', 'email' => 'audit@example.test', 'phone' => '+221770001111',
            'address' => 'Adresse fictive', 'region' => 'Dakar', 'subject' => 'Objet fictif',
            'description' => 'Description fictive', 'request_date' => today(),
            'status' => RequestWorkflowService::LEGACY_MAP[$state], 'workflow_status' => $state,
            'admin_comment' => 'SECRET_INTERNE', 'document_notes' => 'NOTE_SIGNATURE_INTERNE',
        ]);
    }

    public function test_lookup_form_is_shown_without_code(): void
    {
        $this->get('/suivi')
            ->assertOk()
            ->assertSee('Référence de la demande')
            ->assertDontSee('Code reçu par email');
    }

    public function test_valid_code_displays_dossier_directly_without_email_verification(): void
    {
        $dossier = $this->dossier('en_revue');
        $this->get('/suivi?code='.$dossier->tracking_code)
            ->assertOk()
            ->assertSee($dossier->tracking_code)
            ->assertSee('En cours d’étude')
            ->assertSee('Fictif Audit')
            ->assertSee('Objet fictif');
    }

    public function test_post_lookup_redirects_to_dossier(): void
    {
        $dossier = $this->dossier();
        $this->post('/suivi', ['tracking_code' => $dossier->tracking_code])
            ->assertRedirect(route('suivi.direct', ['code' => $dossier->tracking_code]));
    }

    public function test_lookup_normalizes_spaces_and_case(): void
    {
        $dossier = $this->dossier();
        $lower = strtolower($dossier->tracking_code);
        $this->post('/suivi', ['tracking_code' => '  '.$lower.'  '])
            ->assertRedirect(route('suivi.direct', ['code' => $dossier->tracking_code]));
    }

    public function test_unknown_reference_shows_error(): void
    {
        $this->post('/suivi', ['tracking_code' => 'CSAR-INEXISTANT1'])
            ->assertSessionHas('tracking_error');
        $this->get('/suivi?code=CSAR-INEXISTANT1')
            ->assertOk()
            ->assertSee('Référence introuvable');
    }

    public function test_internal_comments_are_never_leaked(): void
    {
        $dossier = $this->dossier('validee_dg');
        $html = $this->get('/suivi?code='.$dossier->tracking_code)->assertOk()->getContent();
        $this->assertStringNotContainsString('SECRET_INTERNE', $html);
        $this->assertStringNotContainsString('NOTE_SIGNATURE_INTERNE', $html);
    }

    public function test_public_reason_is_visible_for_rejection(): void
    {
        $dossier = $this->dossier('rejetee');
        $dossier->update(['workflow_history' => [[
            'action' => 'Transition', 'to_status' => 'rejetee', 'timestamp' => now()->toIso8601String(),
            'public_comment' => 'Dossier incomplet — motif public',
        ]]]);
        $this->get('/suivi?code='.$dossier->tracking_code)
            ->assertOk()
            ->assertSee('Dossier incomplet — motif public');
    }

    public function test_pdf_download_is_direct_with_code(): void
    {
        $dossier = $this->dossier();
        $response = $this->get('/telecharger-pdf/'.$dossier->tracking_code);
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_pdf_unknown_code_redirects_with_error(): void
    {
        $this->get('/telecharger-pdf/CSAR-INEXISTANT1')
            ->assertRedirect(route('suivi.direct', ['code' => 'CSAR-INEXISTANT1']));
    }

    public function test_verify_route_redirects_to_tracking(): void
    {
        $dossier = $this->dossier();
        $response = $this->get('/fr/verifier/'.$dossier->tracking_code);
        $response->assertRedirect(route('suivi.direct', ['code' => $dossier->tracking_code]));
    }

    public function test_timeline_is_displayed(): void
    {
        $dossier = $this->dossier('en_revue');
        $dossier->update(['workflow_history' => [[
            'action' => 'Transition', 'to_status' => 'en_revue', 'timestamp' => now()->toIso8601String(),
        ]]]);
        $this->get('/suivi?code='.$dossier->tracking_code)
            ->assertOk()
            ->assertSee('Historique de votre demande');
    }
}

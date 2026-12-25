<?php

namespace Tests\Feature;

use App\Models\AidTicket;
use App\Models\PublicRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tickets de retrait des demandes d'aide : émission par le DTL,
 * visibilité sur le suivi public, scan par l'APK scanner existante.
 */
class AidTicketTest extends TestCase
{
    use RefreshDatabase;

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

    private function makeApprovedRequest(): PublicRequest
    {
        return PublicRequest::create([
            'tracking_code' => 'CSAR-TKT'.strtoupper(substr(md5(uniqid()), 0, 8)),
            'type' => 'aide_alimentaire',
            'status' => 'approved',
            'workflow_status' => 'approuvee',
            'full_name' => 'Bénéficiaire Test',
            'phone' => '770000000',
            'email' => 'benef@test.sn',
            'region' => 'Dakar',
            'address' => 'Dakar',
            'description' => 'Demande test.',
            'request_date' => now()->toDateString(),
            'subject' => 'Test ticket',
            'dtl_transmitted_at' => now(),
        ]);
    }

    private function ticketPayload(array $overrides = []): array
    {
        return array_merge([
            'pickup_location' => 'Magasin central de Dakar',
            'pickup_instructions' => 'Présentez-vous avec votre CNI.',
            'items' => [
                ['label' => 'Riz', 'quantity' => 25, 'unit' => 'kg'],
                ['label' => 'Huile', 'quantity' => 5, 'unit' => 'litres'],
            ],
        ], $overrides);
    }

    public function test_dtl_issues_ticket_and_demande_enters_processing(): void
    {
        $dtl = $this->makeUser('dtl');
        $demande = $this->makeApprovedRequest();

        $this->actingAs($dtl, 'dtl')
            ->post("/dtl/demandes/{$demande->id}/ticket", $this->ticketPayload())
            ->assertRedirect();

        $ticket = AidTicket::where('public_request_id', $demande->id)->first();
        $this->assertNotNull($ticket);
        $this->assertSame('issued', $ticket->status);
        $this->assertCount(2, $ticket->items);
        $this->assertStringStartsWith('TCK-', $ticket->ticket_code);
        $this->assertSame('en_cours_traitement', $demande->fresh()->workflow_status);
    }

    public function test_duplicate_active_ticket_is_rejected(): void
    {
        $dtl = $this->makeUser('dtl');
        $demande = $this->makeApprovedRequest();
        $demande->update(['workflow_status' => 'en_cours_traitement']);

        $this->actingAs($dtl, 'dtl')->post("/dtl/demandes/{$demande->id}/ticket", $this->ticketPayload());
        $this->actingAs($dtl, 'dtl')->post("/dtl/demandes/{$demande->id}/ticket", $this->ticketPayload());

        $this->assertSame(1, AidTicket::where('public_request_id', $demande->id)->count());
    }

    public function test_tracking_page_shows_ticket_section(): void
    {
        $demande = $this->makeApprovedRequest();
        $ticket = AidTicket::create([
            'public_request_id' => $demande->id,
            'pickup_location' => 'Magasin de Thiès',
            'issued_at' => now(),
        ]);
        $ticket->items()->create(['label' => 'Riz', 'quantity' => 25, 'unit' => 'kg']);

        $this->get('/suivi?code='.$demande->tracking_code)
            ->assertOk()
            ->assertSee('Votre ticket de retrait')
            ->assertSee($ticket->ticket_code)
            ->assertSee('Magasin de Thiès')
            ->assertSee('Riz');
    }

    public function test_ticket_pdf_downloads_with_qr_token(): void
    {
        $demande = $this->makeApprovedRequest();
        $ticket = AidTicket::create([
            'public_request_id' => $demande->id,
            'pickup_location' => 'Magasin central',
            'issued_at' => now(),
        ]);
        $ticket->items()->create(['label' => 'Riz', 'quantity' => 25, 'unit' => 'kg']);

        $response = $this->get('/suivi/ticket/'.$ticket->qr_token);
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_ticket_pdf_rejects_unknown_token(): void
    {
        $this->get('/suivi/ticket/token_inconnu')->assertRedirect();
    }

    public function test_scanner_verify_and_collect_flow(): void
    {
        $agent = $this->makeUser('inspecteur');
        Sanctum::actingAs($agent);

        $demande = $this->makeApprovedRequest();
        $ticket = AidTicket::create([
            'public_request_id' => $demande->id,
            'pickup_location' => 'Magasin central',
            'issued_at' => now(),
        ]);
        $ticket->items()->create(['label' => 'Riz', 'quantity' => 25, 'unit' => 'kg']);

        // 1. Vérification sans effet de bord
        $verify = $this->postJson("/mobile/v1/distribution/tickets/{$ticket->qr_token}/verify");
        $verify->assertOk()->assertJson(['success' => true]);
        $this->assertSame('Bénéficiaire Test', $verify->json('data.beneficiary.full_name'));
        $this->assertSame('Magasin central', $verify->json('data.planning.name'));
        $this->assertSame('issued', $ticket->fresh()->status);

        // 2. Remise du kit
        $collect = $this->postJson("/mobile/v1/distribution/tickets/{$ticket->qr_token}/collect", ['scan_location' => 'Entrepôt A']);
        $collect->assertOk()->assertJson(['success' => true]);
        $this->assertSame('collected', $ticket->fresh()->status);
        $this->assertSame($agent->id, $ticket->fresh()->collected_by);

        // 3. Deuxième scan refusé
        $again = $this->postJson("/mobile/v1/distribution/tickets/{$ticket->qr_token}/collect");
        $again->assertStatus(422)->assertJson(['success' => false]);

        // 4. Traçabilité dans le dossier
        $actions = collect($demande->fresh()->workflow_history)->pluck('action')->implode('|');
        $this->assertStringContainsString('Kit remis au bénéficiaire', $actions);
    }

    public function test_cancelled_ticket_cannot_be_scanned(): void
    {
        $agent = $this->makeUser('inspecteur');
        Sanctum::actingAs($agent);

        $demande = $this->makeApprovedRequest();
        $ticket = AidTicket::create([
            'public_request_id' => $demande->id,
            'pickup_location' => 'Magasin central',
            'issued_at' => now(),
            'status' => 'cancelled',
        ]);

        $this->postJson("/mobile/v1/distribution/tickets/{$ticket->qr_token}/verify")
            ->assertStatus(422)->assertJson(['success' => false]);
    }

    public function test_dtl_can_cancel_unscanned_ticket(): void
    {
        $dtl = $this->makeUser('dtl');
        $demande = $this->makeApprovedRequest();
        $ticket = AidTicket::create([
            'public_request_id' => $demande->id,
            'pickup_location' => 'Magasin central',
            'issued_at' => now(),
        ]);

        $this->actingAs($dtl, 'dtl')
            ->post("/dtl/demandes/{$demande->id}/ticket/cancel")
            ->assertRedirect();

        $this->assertSame('cancelled', $ticket->fresh()->status);

        // Un nouveau ticket peut être émis après annulation
        $this->actingAs($dtl, 'dtl')->post("/dtl/demandes/{$demande->id}/ticket", $this->ticketPayload());
        $this->assertSame(2, AidTicket::where('public_request_id', $demande->id)->count());
    }

    public function test_collected_ticket_cannot_be_cancelled(): void
    {
        $dtl = $this->makeUser('dtl');
        $demande = $this->makeApprovedRequest();
        $ticket = AidTicket::create([
            'public_request_id' => $demande->id,
            'pickup_location' => 'Magasin central',
            'issued_at' => now(),
            'status' => 'collected',
            'collected_at' => now(),
        ]);

        $this->actingAs($dtl, 'dtl')->post("/dtl/demandes/{$demande->id}/ticket/cancel");
        $this->assertSame('collected', $ticket->fresh()->status);
    }
}

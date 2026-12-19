<?php

namespace Tests\Feature;

use App\Models\AidTicket;
use App\Models\PublicRequest;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Circuit « kit prêt » : le DTL émet le ticket, le magasinier prépare le kit
 * et le marque prêt dans l'APK, puis le scan final confirme la remise.
 */
class MagasinierKitReadyTest extends TestCase
{
    use RefreshDatabase;

    private function makeDemandeWithTicket(?int $warehouseId = null): array
    {
        $demande = PublicRequest::create([
            'tracking_code' => 'CSAR-TK' . strtoupper(substr(uniqid(), -8)),
            'full_name' => 'Test Beneficiaire',
            'email' => 'benef@test.sn',
            'phone' => '770000000',
            'type' => 'aide_alimentaire',
            'subject' => 'Aide',
            'description' => 'Test',
            'address' => 'Dakar', 'region' => 'Dakar', 'city' => 'Dakar', 'commune' => 'Dakar', 'menages' => 1,
            'workflow_status' => 'en_cours_traitement',
            'dtl_transmitted_at' => now(), 'request_date' => now(),
        ]);
        $ticket = AidTicket::create([
            'public_request_id' => $demande->id,
            'warehouse_id' => $warehouseId,
            'pickup_location' => $warehouseId ? null : 'Guédiawaye, Mairie',
            'issued_at' => now(),
        ]);
        $ticket->items()->create(['label' => 'Riz', 'quantity' => 25, 'unit' => 'kg']);
        return [$demande, $ticket];
    }

    private function makeMagasinier(?int $warehouseId = null): User
    {
        $u = new User([
            'name' => 'Magasinier Test',
            'email' => 'mag' . uniqid() . '@test.sn',
            'password' => bcrypt('pass'),
            'is_active' => true,
            'warehouse_id' => $warehouseId,
        ]);
        $u->role = 'magasinier';
        $u->save();
        return $u;
    }

    public function test_magasinier_sees_tickets_of_his_warehouse_and_free_location(): void
    {
        $warehouse = Warehouse::create(['address' => 'Dakar', 'latitude' => 14.7, 'longitude' => -17.4, 'region' => 'Dakar', 'city' => 'Dakar', 'name' => 'Entrepôt Test', 'status' => 'active']);
        $magasinier = $this->makeMagasinier($warehouse->id);
        [$d1, $t1] = $this->makeDemandeWithTicket($warehouse->id);
        [$d2, $t2] = $this->makeDemandeWithTicket(null); // lieu libre

        // un ticket d'un AUTRE entrepôt ne doit pas apparaître
        $autre = Warehouse::create(['address' => 'Dakar', 'latitude' => 14.7, 'longitude' => -17.4, 'region' => 'Dakar', 'city' => 'Dakar', 'name' => 'Autre Entrepôt', 'status' => 'active']);
        [$d3, $t3] = $this->makeDemandeWithTicket($autre->id);

        Sanctum::actingAs($magasinier);
        $response = $this->getJson('/api/warehouse/v1/aid-tickets');
        $response->assertOk();
        $codes = collect($response->json('data'))->pluck('ticket_code');
        $this->assertContains($t1->ticket_code, $codes);
        $this->assertContains($t2->ticket_code, $codes);
        $this->assertNotContains($t3->ticket_code, $codes);
    }

    public function test_magasinier_marks_kit_ready_and_dtl_is_notified(): void
    {
        $warehouse = Warehouse::create(['address' => 'Dakar', 'latitude' => 14.7, 'longitude' => -17.4, 'region' => 'Dakar', 'city' => 'Dakar', 'name' => 'Entrepôt Test', 'status' => 'active']);
        $magasinier = $this->makeMagasinier($warehouse->id);
        $dtl = new User([
            'name' => 'DTL', 'email' => 'dtl' . uniqid() . '@test.sn',
            'password' => bcrypt('pass'), 'is_active' => true,
        ]);
        $dtl->role = 'dtl';
        $dtl->save();
        [$demande, $ticket] = $this->makeDemandeWithTicket($warehouse->id);

        Sanctum::actingAs($magasinier);
        $this->postJson("/api/warehouse/v1/aid-tickets/{$ticket->id}/ready")->assertOk();

        $ticket->refresh();
        $this->assertTrue($ticket->isReady());
        $this->assertEquals($magasinier->id, $ticket->ready_by);
        $this->assertDatabaseHas('notifications', [
            'type' => 'kit_pret',
            'user_id' => $dtl->id,
        ]);
    }

    public function test_magasinier_cannot_mark_ready_kit_of_other_warehouse(): void
    {
        $warehouse = Warehouse::create(['address' => 'Dakar', 'latitude' => 14.7, 'longitude' => -17.4, 'region' => 'Dakar', 'city' => 'Dakar', 'name' => 'Entrepôt A', 'status' => 'active']);
        $autre = Warehouse::create(['address' => 'Dakar', 'latitude' => 14.7, 'longitude' => -17.4, 'region' => 'Dakar', 'city' => 'Dakar', 'name' => 'Entrepôt B', 'status' => 'active']);
        $magasinier = $this->makeMagasinier($warehouse->id);
        [$demande, $ticket] = $this->makeDemandeWithTicket($autre->id);

        Sanctum::actingAs($magasinier);
        $this->postJson("/api/warehouse/v1/aid-tickets/{$ticket->id}/ready")->assertForbidden();
    }

    public function test_collected_kit_cannot_be_marked_ready(): void
    {
        $magasinier = $this->makeMagasinier();
        [$demande, $ticket] = $this->makeDemandeWithTicket(null);
        $ticket->update(['status' => AidTicket::STATUS_COLLECTED, 'collected_at' => now()]);

        Sanctum::actingAs($magasinier);
        $this->postJson("/api/warehouse/v1/aid-tickets/{$ticket->id}/ready")->assertStatus(422);
    }

    public function test_dtl_ticket_creation_notifies_warehouse_magasinier(): void
    {
        $warehouse = Warehouse::create(['address' => 'Dakar', 'latitude' => 14.7, 'longitude' => -17.4, 'region' => 'Dakar', 'city' => 'Dakar', 'name' => 'Entrepôt Notif', 'status' => 'active']);
        $magasinier = $this->makeMagasinier($warehouse->id);
        $autreMagasinier = $this->makeMagasinier(null);

        $dtl = new User([
            'name' => 'DTL', 'email' => 'dtl' . uniqid() . '@test.sn',
            'password' => bcrypt('pass'), 'is_active' => true,
        ]);
        $dtl->role = 'dtl';
        $dtl->save();
        $demande = PublicRequest::create([
            'tracking_code' => 'CSAR-TN' . strtoupper(substr(uniqid(), -8)),
            'full_name' => 'Benef',
            'email' => 'b@test.sn',
            'phone' => '770000000',
            'type' => 'aide_alimentaire',
            'subject' => 'Aide',
            'description' => 'Test',
            'address' => 'Dakar', 'region' => 'Dakar', 'city' => 'Dakar', 'commune' => 'Dakar', 'menages' => 1,
            'workflow_status' => 'en_cours_traitement',
            'dtl_transmitted_at' => now(), 'request_date' => now(),
        ]);

        // Appel direct du contrôleur : le middleware de portail exige une session
        // web complète (hors scope du test unitaire de notification).
        $this->actingAs($dtl);
        app()->make(\App\Http\Controllers\Dtl\DemandeController::class)
            ->storeTicket(new \Illuminate\Http\Request([
                'warehouse_id' => $warehouse->id,
                'items' => [['label' => 'Riz', 'quantity' => 25, 'unit' => 'kg']],
            ]), $demande->id);

        $this->assertDatabaseHas('notifications', [
            'type' => 'kit_a_preparer',
            'user_id' => $magasinier->id,
        ]);
    }
}

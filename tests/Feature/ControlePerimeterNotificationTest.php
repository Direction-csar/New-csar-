<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\InspectorWarehouseAssignment;
use App\Models\Notification;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\StockCircuitSchema;
use Tests\TestCase;

/**
 * Tests obligatoires de la rectification fonctionnelle :
 *  1/2. Cloisonnement géographique des inspecteurs (accès + notification)
 *  3. Transmission réservée au magasinier affecté au magasin concerné
 *  4. Le magasinier ne consulte que son magasin
 *  5. L'inspecteur ne consulte que ses magasins et opérations affectés
 *  6/7. Le module Gestion du contrôle consulte tout mais ne valide rien
 *  8/9. Circuit de notifications : bons destinataires, état de lecture
 * 10. Traçabilité d'audit de chaque entrée/sortie/transfert/inventaire/contrôle
 */
class ControlePerimeterNotificationTest extends TestCase
{
    use StockCircuitSchema;

    protected User $dg;
    protected User $dtl;
    protected User $controle;
    protected User $inspDakar;
    protected User $inspThies;
    protected User $magDakar;
    protected User $magThies;
    protected Warehouse $wDakar;
    protected Warehouse $wThies;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();

        $this->dg = $this->makeUser('dg');
        $this->dtl = $this->makeUser('dtl');
        $this->controle = $this->makeUser('controle');
        $this->inspDakar = $this->makeUser('inspecteur');
        $this->inspThies = $this->makeUser('inspecteur');
        $this->magDakar = $this->makeUser('magasinier');
        $this->magThies = $this->makeUser('magasinier');

        $this->wDakar = Warehouse::create([
            'name' => 'Magasin Dakar TEST', 'region' => 'Dakar', 'city' => 'Dakar',
            'capacity' => 1000, 'current_stock' => 100, 'status' => 'active', 'is_active' => true,
        ]);
        $this->wThies = Warehouse::create([
            'name' => 'Magasin Thiès TEST', 'region' => 'Thiès', 'city' => 'Thiès',
            'capacity' => 1000, 'current_stock' => 100, 'status' => 'active', 'is_active' => true,
        ]);

        Product::create(['name' => 'Riz', 'category' => 'Céréales', 'unit' => 'kg',
            'description' => json_encode(['formats_kg' => [25, 50]]), 'is_active' => true]);

        $this->magDakar->warehouse_id = $this->wDakar->id;
        $this->magDakar->save();
        $this->magThies->warehouse_id = $this->wThies->id;
        $this->magThies->save();

        // Périmètres strictement régionaux : Dakar↔Dakar, Thiès↔Thiès
        foreach ([[$this->inspDakar, $this->wDakar], [$this->inspThies, $this->wThies]] as [$insp, $wh]) {
            InspectorWarehouseAssignment::create([
                'inspector_id' => $insp->id, 'warehouse_id' => $wh->id,
                'assigned_by' => $this->dtl->id, 'is_active' => true,
            ]);
        }

        // Stock initial vérifié dans chaque magasin
        foreach ([[$this->wDakar, 'INIT-DAK'], [$this->wThies, 'INIT-THI']] as [$wh, $ref]) {
            StockMovement::create([
                'warehouse_id' => $wh->id, 'type' => 'entry', 'quantity' => 100,
                'reason' => 'Riz [50kg] — Stock initial', 'reference' => $ref,
                'created_by' => $this->dg->id, 'status' => 'verified',
            ]);
        }
    }

    private function makeUser(string $role): User
    {
        $user = User::create([
            'name' => 'TEST ' . $role . ' ' . substr(md5(uniqid()), 0, 4),
            'email' => $role . substr(md5(uniqid()), 0, 8) . '@csar.test',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $user->role = $role;
        $user->save();
        return $user->refresh();
    }

    private function svc(): \App\Services\Magasin\StockOperationService
    {
        return app(\App\Services\Magasin\StockOperationService::class);
    }

    private function stock(): \App\Services\Magasin\WarehouseStockService
    {
        return app(\App\Services\Magasin\WarehouseStockService::class);
    }

    private function makeOperation(int $warehouseId): StockOperation
    {
        $r = $this->svc()->create($this->dg, [
            'type' => 'exit', 'warehouse_id' => $warehouseId,
            'produit' => 'Riz', 'unite' => 'kg', 'format' => 50,
            'quantity_requested' => 5, 'quantity_requested_kg' => 250,
            'instructions' => 'Sortie de test',
        ]);
        $this->assertTrue($r['ok'], $r['message'] ?? '');
        return $r['operation'];
    }

    /** 1. Un inspecteur de Thiès ne peut pas accéder à un magasin non affecté de Dakar. */
    public function test_inspecteur_thies_ne_peut_pas_acceder_au_magasin_de_dakar(): void
    {
        // Vérité métier (service) — comparaison sur relations réelles, pas de noms de régions
        $this->assertFalse($this->stock()->inspectorCanAccessWarehouse($this->inspThies, $this->wDakar->id));
        $this->assertTrue($this->stock()->inspectorCanAccessWarehouse($this->inspThies, $this->wThies->id));

        // Appel direct API : fiche de stock du magasin de Dakar
        Sanctum::actingAs($this->inspThies, ['inspector']);
        $this->getJson("/api/warehouse/v1/warehouses/{$this->wDakar->id}/sheet")->assertForbidden();
        $this->getJson("/api/warehouse/v1/stock-status?warehouse_id={$this->wDakar->id}")->assertForbidden();
        $this->getJson("/api/warehouse/v1/warehouses/{$this->wThies->id}/sheet")->assertOk();

        // Liste des magasins API : Thiès uniquement pour l'inspecteur de Thiès
        $ids = collect($this->getJson('/api/warehouse/v1/warehouses')->assertOk()->json())->pluck('id');
        $this->assertContains($this->wThies->id, $ids);
        $this->assertNotContains($this->wDakar->id, $ids);

        // Alertes API : pas de données de Dakar
        $alertIds = collect($this->getJson('/api/warehouse/v1/alerts?threshold=10000')->json('alerts'))->pluck('warehouse_id');
        $this->assertNotContains($this->wDakar->id, $alertIds);
    }

    /** 1bis. Le reçu d'un mouvement du magasin de Dakar est inaccessible à l'inspecteur de Thiès. */
    public function test_recu_hors_perimetre_inaccessible(): void
    {
        Sanctum::actingAs($this->inspThies, ['inspector']);
        $this->getJson('/api/warehouse/v1/receipt/INIT-DAK')->assertForbidden();
        $this->getJson('/api/warehouse/v1/receipt/INIT-THI')->assertOk();
    }

    /** 2/3. Un inspecteur de Thiès ne peut ni recevoir une mission de Dakar, ni notifier un magasinier de Dakar. */
    public function test_inspecteur_thies_ne_peut_pas_notifier_un_magasinier_de_dakar(): void
    {
        $svc = $this->svc();
        $op = $this->makeOperation($this->wDakar->id);

        // La DTL ne peut même pas affecter l'inspecteur de Thiès à une opération de Dakar
        $r = $svc->assignInspector($this->dtl, $op->id, $this->inspThies->id);
        $this->assertFalse($r['ok']);
        $this->assertSame(422, $r['status']);
        $this->assertSame(0, Notification::where('user_id', $this->inspThies->id)->count(),
            'Aucune notification ne doit partir vers un inspecteur hors périmètre');

        // Affectation correcte à l'inspecteur de Dakar — notification envoyée au bon destinataire
        $r = $svc->assignInspector($this->dtl, $op->id, $this->inspDakar->id);
        $this->assertTrue($r['ok'], $r['message'] ?? '');
        $this->assertSame(1, Notification::where('user_id', $this->inspDakar->id)->count());

        // La transmission vers le magasinier de Thiès (non affecté au magasin de Dakar) est refusée
        $r = $svc->transmitToMagasinier($this->inspDakar, $op->id, $this->magThies->id);
        $this->assertFalse($r['ok']);
        $this->assertSame(422, $r['status']);
        $this->assertSame(0, Notification::where('user_id', $this->magThies->id)->count(),
            'Le magasinier de Thiès ne reçoit jamais de notification pour un magasin de Dakar');

        // Transmission vers le magasinier de Dakar : acceptée et notifiée avec deep-link magasinier
        $r = $svc->transmitToMagasinier($this->inspDakar, $op->id, $this->magDakar->id);
        $this->assertTrue($r['ok'], $r['message'] ?? '');
        $notif = Notification::where('user_id', $this->magDakar->id)->latest('id')->first();
        $this->assertNotNull($notif);
        $this->assertSame("/magasinier/operations/{$op->id}", $notif->action_url);
    }

    /** 2bis. Même si l'affectation est forcée en base, la transmission reste bloquée par le périmètre serveur. */
    public function test_transmission_bloquee_meme_si_affectation_forcee(): void
    {
        $op = $this->makeOperation($this->wDakar->id);
        $op->update(['status' => 'affectee_inspecteur', 'assigned_inspector_id' => $this->inspThies->id]);

        $r = $this->svc()->transmitToMagasinier($this->inspThies, $op->id, $this->magDakar->id);
        $this->assertFalse($r['ok']);
        $this->assertSame(403, $r['status']);
        $this->assertSame(0, Notification::where('user_id', $this->magDakar->id)->count());

        // Appel direct API : même refus côté endpoint
        Sanctum::actingAs($this->inspThies, ['inspector']);
        $this->postJson("/api/warehouse/v1/operations/{$op->id}/transmit", [
            'assigned_magasinier_id' => $this->magDakar->id,
        ])->assertForbidden();
    }

    /** 4. Un magasinier ne peut consulter que son magasin. */
    public function test_magasinier_ne_consulte_que_son_magasin(): void
    {
        // Portail web : le magasinier de Dakar est refusé sur le magasin de Thiès
        $this->actingAs($this->magDakar, 'magasinier');
        $this->get(route('magasinier.warehouses.show', $this->wDakar->id))->assertOk();
        $this->get(route('magasinier.warehouses.show', $this->wThies->id))->assertForbidden();

        // Appels API directs
        Sanctum::actingAs($this->magDakar, ['warehouse']);
        $this->getJson("/api/warehouse/v1/stock-status?warehouse_id={$this->wDakar->id}")->assertOk();
        $this->getJson("/api/warehouse/v1/stock-status?warehouse_id={$this->wThies->id}")->assertForbidden();
        $this->getJson('/api/warehouse/v1/receipt/INIT-THI')->assertForbidden();
    }

    /** 5. Un inspecteur ne consulte que ses inspections et magasins affectés. */
    public function test_inspecteur_ne_consulte_que_ses_magasins_et_operations(): void
    {
        $opThies = $this->makeOperation($this->wThies->id);
        $this->svc()->assignInspector($this->dtl, $opThies->id, $this->inspThies->id);
        $opDakar = $this->makeOperation($this->wDakar->id);
        $this->svc()->assignInspector($this->dtl, $opDakar->id, $this->inspDakar->id);

        // Portail web — page magasins : Thiès visible, jamais Dakar
        $this->actingAs($this->inspThies, 'inspecteur');
        $html = $this->get(route('inspecteur.magasins.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Magasin Thiès TEST', $html);
        $this->assertStringNotContainsString('Magasin Dakar TEST', $html);

        // Détail opération de Dakar : refusé côté web
        $this->get(route('inspecteur.stock-operations.show', $opDakar->id))->assertForbidden();
        $this->get(route('inspecteur.stock-operations.show', $opThies->id))->assertOk();

        // Appels API directs
        Sanctum::actingAs($this->inspThies, ['inspector']);
        $this->getJson("/api/warehouse/v1/operations/{$opDakar->id}")->assertForbidden();
        $this->getJson("/api/warehouse/v1/operations/{$opThies->id}")->assertOk();
    }

    /** 6/7. Le module Gestion du contrôle consulte les données nationales mais ne valide rien. */
    public function test_controle_consulte_tout_ne_valide_rien(): void
    {
        $opThies = $this->makeOperation($this->wThies->id);
        $this->svc()->assignInspector($this->dtl, $opThies->id, $this->inspThies->id);
        $this->svc()->transmitToMagasinier($this->inspThies, $opThies->id, $this->magThies->id);
        $this->svc()->execute($this->magThies, $opThies->id, ['quantity_executed' => 5, 'quantity_executed_kg' => 250]);
        $opDakar = $this->makeOperation($this->wDakar->id);

        // Toutes les pages de consultation nationales répondent
        $this->actingAs($this->controle, 'controle');
        foreach (['controle.dashboard', 'controle.operations.index', 'controle.mouvements.index', 'controle.inspections.index', 'controle.anomalies.index', 'controle.historique.index', 'controle.notifications.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        // Vision nationale : les magasins des DEUX régions sont visibles
        $html = $this->get(route('controle.operations.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Magasin Thiès TEST', $html);
        $this->assertStringContainsString('Magasin Dakar TEST', $html);
        $this->get(route('controle.operations.show', $opDakar->id))->assertOk();

        // Validation opérationnelle interdite — service
        $r = $this->svc()->verify($this->controle, $opThies->id);
        $this->assertFalse($r['ok']);
        $this->assertSame('executee', $opThies->fresh()->status, 'Aucune validation ne doit être enregistrée');

        // Vérification de mouvement — refusée aussi pour le rôle contrôle
        $m = StockMovement::where('stock_operation_id', $opThies->id)->first();
        $m2 = StockMovement::create([
            'warehouse_id' => $this->wThies->id, 'type' => 'entry', 'quantity' => 3,
            'reason' => 'Riz [50kg] — Test contrôle', 'reference' => 'MV-CTRL',
            'created_by' => $this->magThies->id, 'status' => 'en_attente',
        ]);
        $r = $this->stock()->verifyPendingMovement($this->controle, $m2->id);
        $this->assertFalse($r['ok']);
        $this->assertSame(403, $r['status']);
        $r = $this->stock()->rejectPendingMovement($this->controle, $m2->id, 'Tentative');
        $this->assertFalse($r['ok']);
        $this->assertSame('en_attente', $m2->fresh()->status);

        // Appel direct API : aucun accès au circuit opérationnel
        Sanctum::actingAs($this->controle);
        $this->postJson("/api/warehouse/v1/operations/{$opThies->id}/verify")->assertForbidden();
        $this->postJson("/api/warehouse/v1/pending-movements/{$m2->id}/verify")->assertForbidden();
        $this->postJson('/api/warehouse/v1/movements', [
            'warehouse_id' => $this->wThies->id, 'movement_type' => 'exit',
            'label' => 'X', 'sacs' => 1, 'kg' => 50, 'format' => 50, 'product_id' => 1, 'movement_date' => '2026-12-01',
        ])->assertForbidden();
    }

    /** 8/9. Circuit complet : chaque événement notifie le bon destinataire, jamais hors périmètre. */
    public function test_notifications_circuit_complet_bons_destinataires(): void
    {
        $op = $this->makeOperation($this->wThies->id);
        // Création : DTL + contrôle informés, aucun acteur terrain
        $this->assertGreaterThanOrEqual(1, Notification::where('user_id', $this->dtl->id)->count());
        $this->assertGreaterThanOrEqual(1, Notification::where('user_id', $this->controle->id)->count());
        $this->assertSame(0, Notification::where('user_id', $this->inspThies->id)->count());
        $this->assertSame(0, Notification::where('user_id', $this->inspDakar->id)->count());

        // Affectation : inspecteur de Thiès + contrôle ; l'inspecteur de Dakar reste à zéro
        $this->svc()->assignInspector($this->dtl, $op->id, $this->inspThies->id);
        $this->assertSame(1, Notification::where('user_id', $this->inspThies->id)->count());
        $this->assertSame(0, Notification::where('user_id', $this->inspDakar->id)->count());
        $notif = Notification::where('user_id', $this->inspThies->id)->latest('id')->first();
        $this->assertSame("/inspecteur/operations/{$op->id}", $notif->action_url);

        // Transmission : magasinier de Thiès notifié ; le magasinier de Dakar jamais
        $this->svc()->transmitToMagasinier($this->inspThies, $op->id, $this->magThies->id);
        $this->assertSame(1, Notification::where('user_id', $this->magThies->id)->count());
        $this->assertSame(0, Notification::where('user_id', $this->magDakar->id)->count());

        // Exécution : retour à l'inspecteur + supervision
        $avant = Notification::where('user_id', $this->inspThies->id)->count();
        $this->svc()->execute($this->magThies, $op->id, ['quantity_executed' => 5, 'quantity_executed_kg' => 250]);
        $this->assertSame($avant + 1, Notification::where('user_id', $this->inspThies->id)->count());

        // Vérification : magasinier + supervision + DG informés du résultat
        $avantMag = Notification::where('user_id', $this->magThies->id)->count();
        $avantDg = Notification::where('user_id', $this->dg->id)->count();
        $this->svc()->verify($this->inspThies, $op->id, 'Conforme');
        $this->assertSame($avantMag + 1, Notification::where('user_id', $this->magThies->id)->count());
        $this->assertSame($avantDg + 1, Notification::where('user_id', $this->dg->id)->count());

        // État de lecture : badge non lues puis marquage — web et API JSON du flux
        $this->actingAs($this->magThies, 'magasinier');
        $feed = $this->getJson(route('magasinier.notifications.feed'))->assertOk()->json();
        $this->assertSame(2, $feed['unread_count']);
        $n = Notification::where('user_id', $this->magThies->id)->oldest('id')->first();
        $this->post(route('magasinier.notifications.mark-read', $n->id))->assertOk();
        $this->assertTrue((bool) $n->fresh()->read);
        $this->assertNotNull($n->fresh()->read_at);

        // Clic : la notification s'ouvre vers la page métier (deep-link relatif interne)
        $n2 = Notification::where('user_id', $this->magThies->id)->where('read', false)->first();
        $resp = $this->get(route('magasinier.notifications.open', $n2->id));
        $resp->assertRedirect("/magasinier/operations/{$op->id}");

        // Isolation : impossible de marquer la notification d'un autre utilisateur
        $autre = Notification::where('user_id', $this->inspThies->id)->first();
        $this->post(route('magasinier.notifications.mark-read', $autre->id))->assertNotFound();

        // Tout marquer comme lu
        $this->post(route('magasinier.notifications.mark-all-read'));
        $this->assertSame(0, Notification::where('user_id', $this->magThies->id)->where('read', false)->count());
    }

    /** 8bis. Mouvements directs : l'inspecteur du périmètre est notifié, l'autre jamais. */
    public function test_notifications_mouvement_direct_et_inventaire_perimetre(): void
    {
        $r = $this->stock()->recordMovement($this->magThies, [
            'warehouse_id' => $this->wThies->id, 'movement_type' => 'entry',
            'label' => 'Réception directe', 'product_id' => Product::first()->id, 'format' => 50,
            'sacs' => 4, 'kg' => 200, 'movement_date' => '2026-12-01',
        ]);
        $this->assertTrue($r['ok'], $r['message'] ?? '');
        $this->assertSame(1, Notification::where('user_id', $this->inspThies->id)->count());
        $this->assertSame(0, Notification::where('user_id', $this->inspDakar->id)->count(),
            "L'inspecteur de Dakar ne doit jamais être notifié d'un mouvement de Thiès");

        // Vérification : le magasinier est informé de la validation
        $m = StockMovement::where('reference', $r['reference'])->first();
        $this->stock()->verifyPendingMovement($this->inspThies, $m->id);
        $notif = Notification::where('user_id', $this->magThies->id)->latest('id')->first();
        $this->assertStringContainsString('valid', strtolower($notif->title));

        // Inventaire : DTL notifiée (validation réservée) + inspecteur du périmètre informé
        $avantDtl = Notification::where('user_id', $this->dtl->id)->count();
        $r = $this->stock()->recordInventory($this->magThies, [
            'warehouse_id' => $this->wThies->id, 'theoretical_sacs' => 104, 'actual_sacs' => 100,
            'label' => 'Riz [50kg] — Inventaire', 'movement_date' => '2026-12-01',
        ]);
        $this->assertTrue($r['ok'], $r['message'] ?? '');
        $this->assertSame($avantDtl + 1, Notification::where('user_id', $this->dtl->id)->count());
    }

    /** 8ter. Transfert : le magasinier destinataire et les inspecteurs des deux magasins sont notifiés. */
    public function test_notifications_transfert_destinataire(): void
    {
        $r = $this->stock()->recordTransfer($this->magThies, [
            'warehouse_id' => $this->wThies->id, 'destination_warehouse_id' => $this->wDakar->id,
            'label' => 'Transfert test', 'product_id' => Product::first()->id, 'format' => 50,
            'sacs' => 2, 'kg' => 100, 'movement_date' => '2026-12-01',
        ]);
        $this->assertTrue($r['ok'], $r['message'] ?? '');
        // Le magasinier de Dakar (destinataire) est invité à confirmer la réception
        $this->assertSame(1, Notification::where('user_id', $this->magDakar->id)->count());
        // Les inspecteurs des deux magasins sont informés — pas d'autre magasinier
        $this->assertSame(1, Notification::where('user_id', $this->inspThies->id)->count());
        $this->assertSame(1, Notification::where('user_id', $this->inspDakar->id)->count());
    }

    /** 10. Chaque opération de stock possède un historique traçable complet. */
    public function test_tracabilite_audit_complete(): void
    {
        // Entrée directe
        $r1 = $this->stock()->recordMovement($this->magThies, [
            'warehouse_id' => $this->wThies->id, 'movement_type' => 'entry',
            'label' => 'Entrée audit', 'product_id' => Product::first()->id, 'format' => 50,
            'sacs' => 2, 'kg' => 100, 'movement_date' => '2026-12-01',
        ]);
        $this->assertTrue($r1['ok'], $r1['message'] ?? '');
        // Sortie via circuit complet (création → affectation → transmission → exécution → contrôle)
        $op = $this->makeOperation($this->wThies->id);
        $this->svc()->assignInspector($this->dtl, $op->id, $this->inspThies->id);
        $this->svc()->transmitToMagasinier($this->inspThies, $op->id, $this->magThies->id);
        $this->svc()->execute($this->magThies, $op->id, ['quantity_executed' => 5, 'quantity_executed_kg' => 250]);
        $this->svc()->verify($this->inspThies, $op->id);
        // Transfert + inventaire
        $r2 = $this->stock()->recordTransfer($this->magThies, [
            'warehouse_id' => $this->wThies->id, 'destination_warehouse_id' => $this->wDakar->id,
            'label' => 'Transfert audit', 'product_id' => Product::first()->id, 'format' => 50,
            'sacs' => 1, 'kg' => 50, 'movement_date' => '2026-12-01',
        ]);
        $this->assertTrue($r2['ok'], $r2['message'] ?? '');
        $r3 = $this->stock()->recordInventory($this->magThies, [
            'warehouse_id' => $this->wThies->id, 'theoretical_sacs' => 96, 'actual_sacs' => 95,
            'label' => 'Riz [50kg] — Inventaire audit', 'movement_date' => '2026-12-01',
        ]);
        $this->assertTrue($r3['ok'], $r3['message'] ?? '');

        $actions = AuditLog::pluck('action');
        foreach (['stock_movement.create', 'stock_movement.transfer', 'stock_movement.inventory',
            'stock_operation.create', 'stock_operation.assign_inspector', 'stock_operation.transmit',
            'stock_operation.execute', 'stock_operation.verify'] as $expected) {
            $this->assertContains($expected, $actions, "Action d'audit manquante : {$expected}");
        }

        // Chaque audit porte l'acteur, la date, la référence et la donnée traçable
        $audit = AuditLog::where('action', 'stock_operation.verify')->first();
        $this->assertSame($this->inspThies->id, $audit->user_id);
        $this->assertNotNull($audit->created_at);
        $this->assertSame(StockOperation::class, $audit->model_type);

        // La page historique du module contrôle expose ces événements
        $this->actingAs($this->controle, 'controle');
        $html = $this->get(route('controle.historique.index'))->assertOk()->getContent();
        $this->assertStringContainsString('stock_operation.verify', $html);
        $this->assertStringContainsString('stock_movement.inventory', $html);
    }

    /** Isolation portails : le rôle contrôle n'entre pas dans les portails opérationnels. */
    public function test_isolation_portail_controle(): void
    {
        $this->actingAs($this->controle, 'controle');
        $this->get('/inspecteur')->assertRedirect();
        $this->get('/magasinier')->assertRedirect();
    }

    /** Isolation inverse : les acteurs opérationnels n'entrent pas dans le module contrôle. */
    public function test_isolation_inverse_controle(): void
    {
        $this->actingAs($this->inspThies, 'inspecteur');
        $this->get('/controle')->assertRedirect();
    }
}

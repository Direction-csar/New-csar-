<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\StockCircuitSchema;
use Tests\TestCase;

/**
 * Tests de l'API notifications mobiles (/api/warehouse/v1/notifications).
 *
 * Vérifie : réception, filtrage, compteur non-lues, marquage individuel,
 * marquage global, isolation stricte entre utilisateurs, refus des rôles
 * non mobiles (DG / DTL / contrôle) et absence d'accès non authentifié.
 */
class MobileNotificationApiTest extends TestCase
{
    use StockCircuitSchema;

    private User $magasinier;
    private User $inspecteur;
    private User $dg;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();
        $this->magasinier = $this->makeUser('magasinier');
        $this->inspecteur = $this->makeUser('inspecteur');
        $this->dg = $this->makeUser('dg');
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

    private function notif(User $user, array $attrs = []): Notification
    {
        return Notification::create(array_merge([
            'user_id' => $user->id,
            'type' => 'stock_operation',
            'title' => 'Opération de stock à exécuter',
            'message' => 'OP-2026-000042 transmise.',
            'icon' => 'fa-dolly',
            'read' => false,
            'action_url' => '/magasinier/operations/42',
            'data' => ['stock_operation_id' => 42, 'operation_reference' => 'OP-2026-000042'],
        ], $attrs));
    }

    public function test_magasinier_recoit_ses_notifications_avec_contenu_complet(): void
    {
        $n = $this->notif($this->magasinier);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $res = $this->getJson('/api/warehouse/v1/notifications')->assertOk();
        $res->assertJsonCount(1, 'notifications')
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.id', $n->id)
            ->assertJsonPath('notifications.0.title', 'Opération de stock à exécuter')
            ->assertJsonPath('notifications.0.message', 'OP-2026-000042 transmise.')
            ->assertJsonPath('notifications.0.category', 'instruction')
            ->assertJsonPath('notifications.0.read', false)
            ->assertJsonPath('notifications.0.action_url', '/magasinier/operations/42')
            ->assertJsonPath('notifications.0.operation_id', 42)
            ->assertJsonPath('notifications.0.operation_reference', 'OP-2026-000042');
        $this->assertNotNull($res->json('notifications.0.created_at'));
    }

    public function test_unread_count_ne_compte_que_les_non_lues(): void
    {
        $this->notif($this->magasinier);
        $this->notif($this->magasinier, ['read' => true, 'read_at' => now()]);
        $this->notif($this->magasinier);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $this->getJson('/api/warehouse/v1/notifications/unread-count')
            ->assertOk()->assertJsonPath('unread_count', 2);
    }

    public function test_filtres_unread_et_read(): void
    {
        $this->notif($this->magasinier);
        $this->notif($this->magasinier, ['read' => true, 'read_at' => now()]);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $this->getJson('/api/warehouse/v1/notifications?filter=unread')
            ->assertOk()->assertJsonCount(1, 'notifications');
        $this->getJson('/api/warehouse/v1/notifications?filter=read')
            ->assertOk()->assertJsonCount(1, 'notifications');
        $this->getJson('/api/warehouse/v1/notifications')
            ->assertOk()->assertJsonCount(2, 'notifications');
    }

    public function test_marquage_individuel_comme_lu(): void
    {
        $n = $this->notif($this->magasinier);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $this->postJson("/api/warehouse/v1/notifications/{$n->id}/read")
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('notification.read', true);

        $this->assertTrue($n->fresh()->read);
        $this->assertNotNull($n->fresh()->read_at);
        $this->getJson('/api/warehouse/v1/notifications/unread-count')->assertJsonPath('unread_count', 0);
    }

    public function test_marquage_de_toutes_comme_lues(): void
    {
        $this->notif($this->magasinier);
        $this->notif($this->magasinier);
        $this->notif($this->magasinier);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $this->postJson('/api/warehouse/v1/notifications/read-all')
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('marked', 3);
        $this->assertSame(0, Notification::where('user_id', $this->magasinier->id)->where('read', false)->count());
    }

    public function test_isolation_magasinier_ne_voit_pas_les_notifications_de_linspecteur(): void
    {
        $this->notif($this->inspecteur, ['title' => 'Inspection de stock à mener']);
        $this->notif($this->magasinier);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $res = $this->getJson('/api/warehouse/v1/notifications')->assertOk();
        $res->assertJsonCount(1, 'notifications');
        $this->assertSame('Opération de stock à exécuter', $res->json('notifications.0.title'));
    }

    public function test_impossible_de_marquer_la_notification_dun_autre_utilisateur(): void
    {
        $notifInspecteur = $this->notif($this->inspecteur);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        // 404 — la notification d'autrui est indiscernable, jamais modifiée
        $this->postJson("/api/warehouse/v1/notifications/{$notifInspecteur->id}/read")->assertNotFound();
        $this->assertFalse($notifInspecteur->fresh()->read);
    }

    public function test_read_all_ne_touche_pas_les_autres_utilisateurs(): void
    {
        $notifInspecteur = $this->notif($this->inspecteur);
        $this->notif($this->magasinier);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $this->postJson('/api/warehouse/v1/notifications/read-all')->assertOk();
        $this->assertFalse($notifInspecteur->fresh()->read);
    }

    public function test_roles_dg_dtl_controle_refuses(): void
    {
        foreach (['dg', 'dtl', 'controle'] as $role) {
            $user = $this->makeUser($role);
            Sanctum::actingAs($user, ['warehouse']);
            $this->getJson('/api/warehouse/v1/notifications')->assertForbidden();
            $this->getJson('/api/warehouse/v1/notifications/unread-count')->assertForbidden();
        }
    }

    public function test_acces_non_authentifie_refuse(): void
    {
        $this->getJson('/api/warehouse/v1/notifications')->assertUnauthorized();
        $this->getJson('/api/warehouse/v1/notifications/unread-count')->assertUnauthorized();
    }

    public function test_categories_metier_correctement_deduites(): void
    {
        $cases = [
            'Opération de stock à exécuter' => 'instruction',
            'Mouvement exécuté à contrôler' => 'controle',
            'Mouvement validé' => 'validation',
            'Opération vérifiée' => 'validation',
            'Mouvement rejeté' => 'rejet',
            'Anomalie détectée' => 'alerte',
            'Transfert à contrôler' => 'controle',
            'Réception à confirmer' => 'reception',
        ];
        foreach ($cases as $title => $expected) {
            $this->notif($this->magasinier, ['title' => $title]);
        }
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $notifications = $this->getJson('/api/warehouse/v1/notifications')->json('notifications');
        $byTitle = collect($notifications)->keyBy('title');
        foreach ($cases as $title => $expected) {
            $this->assertSame($expected, $byTitle[$title]['category'], "Catégorie erronée pour « $title »");
        }
    }

    public function test_notifications_hors_perimetre_jamais_crees_en_amont(): void
    {
        // Le cloisonnement est garanti à l'émission : un inspecteur de Thiès ne reçoit
        // jamais de notification pour un magasin de Dakar hors affectation — vérifié
        // par ControlePerimeterNotificationTest sur les services. Ici on vérifie que
        // l'API ne fuit rien même si d'autres utilisateurs ont des notifications.
        $autreMagasinier = $this->makeUser('magasinier');
        $this->notif($autreMagasinier, ['title' => 'Opération de stock à exécuter', 'message' => 'Magasin de Dakar']);
        Sanctum::actingAs($this->magasinier, ['warehouse']);

        $this->getJson('/api/warehouse/v1/notifications')
            ->assertOk()->assertJsonCount(0, 'notifications');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\PublicRequest;
use App\Models\User;
use App\Services\RequestWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowPortalNotificationTest extends TestCase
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
            'tracking_code' => 'CSAR-TEST' . strtoupper(substr(md5(uniqid()), 0, 8)),
            'type' => 'aide_alimentaire',
            'status' => 'pending',
            'workflow_status' => $status,
            'full_name' => 'Test Demandeur',
            'phone' => '770000000',
            'email' => 'test@example.com',
            'region' => 'Dakar',
            'address' => 'Rue de test, Dakar',
            'description' => 'Description de test',
            'request_date' => now()->toDateString(),
            'subject' => 'Test notification',
            'urgency' => 'normale',
        ]);
    }

    public function test_transmission_to_dg_notifies_all_dg_users(): void
    {
        $dg1 = $this->makeUser('dg');
        $dg2 = $this->makeUser('dg');
        $dtlUser = $this->makeUser('dtl');
        $admin = $this->makeUser('admin');

        $demande = $this->makeDemande('en_revue');

        $service = app(RequestWorkflowService::class);
        $service->advance($demande, 'transmise_dg', null, $admin);

        $dgNotifs = Notification::whereIn('user_id', [$dg1->id, $dg2->id])
            ->where('type', 'workflow_demande')->get();
        $this->assertCount(2, $dgNotifs, 'Chaque DG doit recevoir une notification');
        $this->assertStringContainsString($demande->tracking_code, $dgNotifs->first()->message);
        $this->assertFalse((bool) $dgNotifs->first()->read);
        $this->assertStringContainsString((string) $demande->id, $dgNotifs->first()->action_url);

        // Le DTL n'est PAS notifié à la transmission au DG
        $this->assertEquals(0, Notification::where('user_id', $dtlUser->id)->count());
    }

    public function test_dg_approval_notifies_all_dtl_users(): void
    {
        $dgUser = $this->makeUser('dg');
        $dtl1 = $this->makeUser('dtl');
        $dtl2 = $this->makeUser('dtl');
        $admin = $this->makeUser('admin');

        $demande = $this->makeDemande('transmise_dg');

        $service = app(RequestWorkflowService::class);
        // Approbation directe par le DG (traverse les étapes intermédiaires)
        $service->dgValidate($demande, true, null, $dgUser);

        $demande->refresh();
        $this->assertEquals('approuvee', $demande->workflow_status);

        $dtlNotifs = Notification::whereIn('user_id', [$dtl1->id, $dtl2->id])
            ->where('type', 'workflow_demande')
            ->where('title', 'like', '%approuvé%')->get();
        $this->assertCount(2, $dtlNotifs, 'Chaque DTL doit recevoir une notification');
        $this->assertStringContainsString($demande->tracking_code, $dtlNotifs->first()->message);
    }

    public function test_inactive_users_are_not_notified(): void
    {
        $dgActif = $this->makeUser('dg');
        $dgInactif = User::factory()->create([
            'role' => 'dg',
            'is_active' => false,
            'two_factor_enabled' => true,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        ]);
        $admin = $this->makeUser('admin');

        $demande = $this->makeDemande('en_revue');
        app(RequestWorkflowService::class)->advance($demande, 'transmise_dg', null, $admin);

        $this->assertEquals(1, Notification::where('user_id', $dgActif->id)->count());
        $this->assertEquals(0, Notification::where('user_id', $dgInactif->id)->count());
    }
}

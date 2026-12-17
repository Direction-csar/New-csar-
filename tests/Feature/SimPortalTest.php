<?php

namespace Tests\Feature;

use App\Models\SimCollector;
use App\Models\SimFiche;
use App\Models\SimMarket;
use App\Models\SimMobileCollection;
use App\Models\SimProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Portail SIM (/admin/sim) : rôle « sim_admin » cloisonné, fiches de collecte,
 * workflow de validation, exports et comptes. SQLite en mémoire uniquement.
 */
class SimPortalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $user = User::factory()->create(['is_active' => true, 'two_factor_enabled' => true, 'two_factor_secret' => 'TESTSECRET1234']);
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function asSimAdmin(): User
    {
        $user = $this->user('sim_admin');
        $this->actingAs($user, 'admin');

        return $user;
    }

    private function market(string $name = 'Marché Test'): SimMarket
    {
        $regionId = DB::table('sim_regions')->insertGetId(['name' => 'Région ' . $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $departmentId = DB::table('sim_departments')->insertGetId(['sim_region_id' => $regionId, 'name' => 'Dept ' . $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        return SimMarket::create(['sim_department_id' => $departmentId, 'name' => $name, 'slug' => Str::slug($name) . Str::random(3), 'market_type' => 'urbain', 'is_active' => true]);
    }

    private function product(string $name = 'Mil souna'): SimProduct
    {
        $categoryId = DB::table('sim_product_categories')->insertGetId(['name' => 'Céréales ' . Str::random(3), 'slug' => 'cer-' . Str::random(5), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        return SimProduct::create(['sim_product_category_id' => $categoryId, 'name' => $name, 'slug' => Str::slug($name) . Str::random(3), 'unit' => 'kg', 'is_active' => true]);
    }

    private function collector(array $zones = []): SimCollector
    {
        return SimCollector::create([
            'name' => 'Enquêteur Test', 'email' => 'enq.' . Str::random(5) . '@test.local', 'phone' => '770000000',
            'password_hash' => password_hash('Secret#2026', PASSWORD_BCRYPT), 'status' => 'active', 'assigned_zones' => $zones,
        ]);
    }

    private function fichePayload(SimMarket $market, SimCollector $collector, SimProduct $product, array $override = []): array
    {
        return array_merge([
            'collector_id' => $collector->id, 'sim_market_id' => $market->id, 'collected_on' => now()->toDateString(), 'survey_type' => 'collecte',
            'lignes' => [['product_id' => $product->id, 'quantity' => 120, 'producteur' => 200, 'detail' => 250, 'demi_gros' => 230, 'gros' => 220]],
            'action' => 'draft',
        ], $override);
    }

    public function test_sim_admin_reaches_every_sim_page(): void
    {
        $this->asSimAdmin();

        foreach (['admin.sim.dashboard', 'admin.sim.map', 'admin.sim.settings', 'admin.sim.affectations', 'admin.sim.accounts',
            'admin.sim.fiches.index', 'admin.sim.fiches.create', 'admin.sim.fiches.exports', 'admin.sim.collectors', 'admin.sim.markets', 'admin.sim.regions'] as $name) {
            $this->get(route($name))->assertOk();
        }
        $this->get(route('admin.sim.fiches.releves', ['type' => 'collecte']))->assertOk();
        $this->get(route('admin.sim.fiches.releves', ['type' => 'consommation']))->assertOk();
    }

    public function test_api_rest_is_reserved_to_general_admin(): void
    {
        $this->asSimAdmin();
        $this->get(route('admin.sim.api'))->assertForbidden();

        $this->actingAs($this->user('admin'), 'admin');
        $this->get(route('admin.sim.api'))->assertOk();
    }

    public function test_sim_login_page_uses_cellule_sim_wording(): void
    {
        $response = $this->get(route('sim.login'));
        $response->assertOk();
        $response->assertSee('chef cellule SIM', false);
        $response->assertDontSee("espace d'administration");
    }

    public function test_sim_admin_is_confined_to_the_sim_module(): void
    {
        $this->asSimAdmin();

        $this->get('/admin')->assertRedirect(route('admin.sim.dashboard'));
        $this->get('/admin/users')->assertRedirect(route('admin.sim.dashboard'));
        $this->get('/admin/entrepots')->assertRedirect(route('admin.sim.dashboard'));
        $this->getJson('/admin/users')->assertStatus(403);
    }

    public function test_regular_admin_still_reaches_admin_and_sim(): void
    {
        $this->actingAs($this->user('admin'), 'admin');

        $this->get(route('admin.sim.dashboard'))->assertOk();
        $this->get(route('admin.sim.fiches.index'))->assertOk();
    }

    public function test_fiche_workflow_draft_submit_validate_lock_reopen(): void
    {
        $this->asSimAdmin();
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $product = $this->product();

        $this->post(route('admin.sim.fiches.store'), $this->fichePayload($market, $collector, $product))->assertRedirect();
        $fiche = SimFiche::firstOrFail();
        $this->assertSame('draft', $fiche->status);
        $this->assertSame(1, $fiche->releves()->count());

        $status = fn (string $action, array $extra = []) => $this->post(route('admin.sim.fiches.status', $fiche), ['action' => $action] + $extra);

        $status('validate')->assertSessionHas('error');
        $status('submit')->assertSessionHas('success');
        $this->assertSame('submitted', $fiche->fresh()->status);

        $status('validate')->assertSessionHas('success');
        $fiche->refresh();
        $this->assertSame('validated', $fiche->status);
        $this->assertNotNull($fiche->reviewed_at);

        $this->get(route('admin.sim.fiches.edit', $fiche))->assertRedirect(route('admin.sim.fiches.show', $fiche));
        $this->delete(route('admin.sim.fiches.destroy', $fiche))->assertSessionHas('error');
        $this->assertDatabaseHas('sim_fiches', ['id' => $fiche->id]);

        $status('reopen')->assertSessionHas('success');
        $this->assertSame('draft', $fiche->fresh()->status);
    }

    public function test_rejection_requires_a_reason_and_records_it(): void
    {
        $this->asSimAdmin();
        $fiche = SimFiche::create(['collected_on' => now(), 'status' => 'submitted']);

        $this->post(route('admin.sim.fiches.status', $fiche), ['action' => 'reject'])->assertSessionHasErrors('rejection_reason');
        $this->post(route('admin.sim.fiches.status', $fiche), ['action' => 'reject', 'rejection_reason' => 'Prix incohérents'])->assertSessionHas('success');

        $this->assertSame('rejected', $fiche->fresh()->status);
        $this->assertSame('Prix incohérents', $fiche->fresh()->rejection_reason);
    }

    public function test_fiche_rejects_duplicate_products_and_future_dates(): void
    {
        $this->asSimAdmin();
        $market = $this->market();
        $collector = $this->collector();
        $product = $this->product();

        $line = ['product_id' => $product->id, 'detail' => 250];
        $this->post(route('admin.sim.fiches.store'), $this->fichePayload($market, $collector, $product, ['lignes' => [$line, $line]]))->assertSessionHasErrors('lignes');
        $this->post(route('admin.sim.fiches.store'), $this->fichePayload($market, $collector, $product, ['collected_on' => now()->addDay()->toDateString()]))->assertSessionHasErrors('collected_on');
        $this->assertSame(0, SimFiche::count());
    }

    public function test_update_replaces_lines_while_draft(): void
    {
        $this->asSimAdmin();
        $market = $this->market();
        $collector = $this->collector();
        $product = $this->product();
        $other = $this->product('Sorgho local');

        $this->post(route('admin.sim.fiches.store'), $this->fichePayload($market, $collector, $product));
        $fiche = SimFiche::firstOrFail();

        $this->put(route('admin.sim.fiches.update', $fiche), $this->fichePayload($market, $collector, $other, ['lignes' => [['product_id' => $other->id, 'detail' => 300]]]))->assertRedirect();

        $this->assertSame(1, $fiche->releves()->count());
        $this->assertSame($other->id, $fiche->releves()->first()->product_id);
    }

    public function test_mobile_submission_creates_and_reuses_a_weekly_fiche(): void
    {
        $market = $this->market();
        $product = $this->product();
        $collector = $this->collector([$market->id]);
        $other = $this->product('Maïs local');

        $token = $this->postJson('/mobile/v1/login', ['email' => $collector->email, 'password' => 'Secret#2026'])->assertOk()->json('data.token');
        $send = fn ($p, array $extra = []) => $this->withToken($token)->postJson('/mobile/v1/collections', array_merge(['market_id' => $market->id, 'product_id' => $p->id, 'retail_price' => 300, 'collection_date' => now()->toDateString()], $extra))->assertOk();

        $send($product);
        $send($other, ['semi_wholesale_price' => 280]);
        $send($product, ['survey_type' => 'consommation']);

        $this->assertSame(2, SimFiche::count());
        $collecte = SimFiche::where('survey_type', 'collecte')->first();
        $this->assertSame('submitted', $collecte->status);
        $this->assertSame(2, $collecte->releves()->count());
        $this->assertEquals(280, SimMobileCollection::where('product_id', $other->id)->value('semi_wholesale_price'));
        $this->assertSame(1, SimFiche::where('survey_type', 'consommation')->first()->releves()->count());
    }

    public function test_new_line_reopens_a_validated_fiche(): void
    {
        $market = $this->market();
        $product = $this->product();
        $collector = $this->collector([$market->id]);
        $token = $this->postJson('/mobile/v1/login', ['email' => $collector->email, 'password' => 'Secret#2026'])->json('data.token');

        $this->withToken($token)->postJson('/mobile/v1/collections', ['market_id' => $market->id, 'product_id' => $product->id, 'retail_price' => 300, 'collection_date' => now()->toDateString()])->assertOk();
        SimFiche::firstOrFail()->update(['status' => 'validated']);
        $this->withToken($token)->postJson('/mobile/v1/collections', ['market_id' => $market->id, 'product_id' => $this->product('Niébé')->id, 'retail_price' => 600, 'collection_date' => now()->toDateString()])->assertOk();

        $this->assertSame('submitted', SimFiche::firstOrFail()->status);
    }

    public function test_dashboard_averages_validated_flagship_prices_only(): void
    {
        $this->asSimAdmin();
        $market = $this->market();
        $collector = $this->collector();
        $mil = $this->product('Mil souna');
        $date = now()->toDateString();

        foreach ([['validated', 300], ['validated', 400], ['submitted', 9000]] as $i => [$status, $price]) {
            $fiche = SimFiche::create(['collector_id' => $collector->id, 'sim_market_id' => $market->id, 'collected_on' => $date, 'survey_type' => 'collecte' . ($i > 1 ? '' : ''), 'status' => $status]);
            SimMobileCollection::create(['fiche_id' => $fiche->id, 'collector_id' => $collector->id, 'market_id' => $market->id, 'product_id' => $mil->id, 'price' => 0, 'retail_price' => $price, 'collection_date' => $date, 'sync_status' => 'synced']);
        }

        $cards = $this->get(route('admin.sim.dashboard'))->assertOk()->viewData('cards');

        $this->assertSame('Mil souna', $cards[0]['name']);
        $this->assertEquals(350, $cards[0]['avg']);
    }

    public function test_exports_return_excel_and_pdf(): void
    {
        $this->asSimAdmin();
        $market = $this->market();
        $this->post(route('admin.sim.fiches.store'), $this->fichePayload($market, $this->collector(), $this->product()));

        $xlsx = $this->get(route('admin.sim.fiches.export', ['format' => 'xlsx']));
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('Content-Type'));

        $this->get(route('admin.sim.fiches.export', ['format' => 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('admin.sim.fiches.export', ['format' => 'csv']))->assertNotFound();
    }

    public function test_affectations_update_the_collector_markets(): void
    {
        $this->asSimAdmin();
        $a = $this->market('Marché A');
        $b = $this->market('Marché B');
        $collector = $this->collector([$a->id]);

        $this->post(route('admin.sim.affectations.save', $collector), ['markets' => [$b->id, $b->id]])->assertRedirect();
        $this->assertSame([$b->id], $collector->fresh()->assigned_zones);

        $this->post(route('admin.sim.affectations.save', $collector), ['markets' => [999999]])->assertSessionHasErrors('markets.0');
    }

    public function test_collector_toggle_and_password_reset_revoke_tokens(): void
    {
        $this->asSimAdmin();
        $collector = $this->collector();
        $collector->createToken('mobile');

        $this->post(route('admin.sim.collectors.toggle', $collector))->assertSessionHas('success');
        $this->assertSame('inactive', $collector->fresh()->status);

        $this->post(route('admin.sim.collectors.reset-password', $collector), ['password' => 'Nouveau#2026', 'password_confirmation' => 'Nouveau#2026'])->assertSessionHas('success');
        $this->assertTrue(password_verify('Nouveau#2026', $collector->fresh()->password_hash));
        $this->assertSame(0, $collector->tokens()->count());
    }

    public function test_sim_admin_cannot_create_privileged_accounts_but_admin_can(): void
    {
        $account = fn (string $role, string $email) => ['name' => 'Compte ' . $role, 'email' => $email, 'role' => $role, 'password' => 'Motdepasse#2026', 'password_confirmation' => 'Motdepasse#2026'];

        $this->asSimAdmin();
        $this->post(route('admin.sim.accounts.store'), $account('sim_admin', 'a@test.local'))->assertSessionHasErrors('role');
        $this->post(route('admin.sim.accounts.store'), $account('admin', 'b@test.local'))->assertSessionHasErrors('role');
        $this->post(route('admin.sim.accounts.store'), $account('agent', 'c@test.local'))->assertSessionHas('success');
        $this->assertSame('agent', User::where('email', 'c@test.local')->value('role'));

        $this->actingAs($this->user('admin'), 'admin');
        $this->post(route('admin.sim.accounts.store'), $account('sim_admin', 'd@test.local'))->assertSessionHas('success');
        $this->assertSame('sim_admin', User::where('email', 'd@test.local')->value('role'));
    }

    public function test_sim_admin_cannot_manage_accounts_outside_the_sim_perimeter(): void
    {
        $this->asSimAdmin();
        $dg = $this->user('dg');
        $peer = $this->user('sim_admin');

        $this->post(route('admin.sim.accounts.toggle', $dg))->assertForbidden();
        $this->post(route('admin.sim.accounts.reset-password', $dg), ['password' => 'Motdepasse#2026', 'password_confirmation' => 'Motdepasse#2026'])->assertForbidden();
        $this->put(route('admin.sim.accounts.update', $dg), ['name' => 'X', 'email' => 'x@test.local', 'role' => 'agent'])->assertForbidden();
        $this->post(route('admin.sim.accounts.toggle', $peer))->assertForbidden();
    }

    public function test_user_without_admin_role_is_refused(): void
    {
        $this->actingAs($this->user('agent'), 'admin');

        $this->get(route('admin.sim.dashboard'))->assertRedirect('/');
    }

    public function test_backfill_groups_existing_mobile_rows_into_fiches(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $product = $this->product();
        $monday = now()->startOfWeek();

        foreach ([$monday->copy(), $monday->copy()->addDay(), $monday->copy()->subWeek()] as $date) {
            SimMobileCollection::create(['collector_id' => $collector->id, 'market_id' => $market->id, 'product_id' => $product->id, 'price' => 0, 'retail_price' => 100, 'collection_date' => $date->toDateString(), 'sync_status' => 'pending']);
        }

        $migration = require database_path('migrations/2026_12_16_000001_create_sim_fiches_table.php');
        $migration->up();

        $this->assertSame(2, SimFiche::count());
        $this->assertSame(0, SimMobileCollection::whereNull('fiche_id')->count());
    }
}

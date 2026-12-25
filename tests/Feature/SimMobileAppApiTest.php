<?php

namespace Tests\Feature;

use App\Models\SimCollector;
use App\Models\SimFiche;
use App\Models\SimMarket;
use App\Models\SimMobileCollection;
use App\Models\SimProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * API mobile SIM v2 (fiches complètes, catalogue, statistiques, notifications).
 */
class SimMobileAppApiTest extends TestCase
{
    use RefreshDatabase;

    private function market(string $name = 'Marché Test'): SimMarket
    {
        $regionId = DB::table('sim_regions')->insertGetId(['name' => 'Région '.$name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $departmentId = DB::table('sim_departments')->insertGetId(['sim_region_id' => $regionId, 'name' => 'Dept '.$name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        return SimMarket::create(['sim_department_id' => $departmentId, 'name' => $name, 'slug' => Str::slug($name).Str::random(3), 'market_type' => 'urbain', 'is_active' => true]);
    }

    private function product(string $name = 'Mil souna', ?string $surveyType = 'collecte', string $catName = 'Céréales'): SimProduct
    {
        $categoryId = DB::table('sim_product_categories')->insertGetId(['name' => $catName.' '.Str::random(3), 'slug' => 'cat-'.Str::random(5), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);

        return SimProduct::create([
            'sim_product_category_id' => $categoryId,
            'code' => Str::upper(Str::slug($name, '_')).'_'.Str::random(3),
            'name' => $name,
            'slug' => Str::slug($name).Str::random(3),
            'unit' => 'kg',
            'survey_type' => $surveyType,
            'is_active' => true,
        ]);
    }

    private function collector(array $zones): SimCollector
    {
        return SimCollector::create([
            'name' => 'Enquêteur Test', 'email' => 'enq.'.Str::random(5).'@test.local', 'phone' => '770000000',
            'password_hash' => password_hash('Secret#2026', PASSWORD_BCRYPT), 'status' => 'active', 'assigned_zones' => $zones,
        ]);
    }

    private function actingCollector(SimCollector $collector): void
    {
        Sanctum::actingAs($collector, ['mobile-collect']);
    }

    public function test_catalog_groups_products_by_category_and_filters_survey_type(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $this->product('Mil souna', 'collecte');
        $this->product('Riz étuvé', 'consommation');
        $this->product('Bovin mâle mature', 'collecte', 'Bétail');
        $this->actingCollector($collector);

        $response = $this->getJson('/mobile/v1/catalog?survey_type=collecte');
        $response->assertOk()->assertJson(['success' => true]);

        $categories = collect($response->json('data'));
        $names = $categories->flatMap(fn ($c) => collect($c['products'])->pluck('name'));
        $this->assertContains('Mil souna', $names);
        $this->assertContains('Bovin mâle mature', $names);
        $this->assertNotContains('Riz étuvé', $names);
        $this->assertEquals('betail', $categories->firstWhere('kind', 'betail')['kind']);
    }

    public function test_submit_fiche_creates_submitted_fiche_with_lines(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $mil = $this->product('Mil souna');
        $bovin = $this->product('Bovin mâle mature', 'collecte', 'Bétail');
        $this->actingCollector($collector);

        $response = $this->postJson('/mobile/v1/fiches', [
            'client_uuid' => 'uuid-test-1',
            'market_id' => $market->id,
            'collection_date' => now()->toDateString(),
            'survey_type' => 'collecte',
            'notes' => 'RAS',
            'items' => [
                ['product_id' => $mil->id, 'quantity' => 100, 'producer_price' => 300, 'retail_price' => 350, 'semi_wholesale_price' => 330, 'wholesale_price' => 320],
                ['product_id' => $bovin->id, 'high_price' => 250000, 'low_price' => 200000],
            ],
        ]);

        $response->assertCreated()->assertJson(['success' => true]);
        $fiche = SimFiche::firstWhere('client_uuid', 'uuid-test-1');
        $this->assertNotNull($fiche);
        $this->assertEquals(SimFiche::STATUS_SUBMITTED, $fiche->status);
        $this->assertEquals('RAS', $fiche->observations);
        $this->assertEquals(2, $fiche->releves()->count());

        $bovinLine = SimMobileCollection::where('product_id', $bovin->id)->first();
        $this->assertEquals(225000, (float) $bovinLine->retail_price);
        $this->assertEquals(250000, (float) $bovinLine->high_price);
        $this->assertEquals('synced', $bovinLine->sync_status);
    }

    public function test_submit_fiche_is_idempotent_on_client_uuid(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $mil = $this->product();
        $this->actingCollector($collector);

        $payload = [
            'client_uuid' => 'uuid-retry',
            'market_id' => $market->id,
            'collection_date' => now()->toDateString(),
            'items' => [['product_id' => $mil->id, 'retail_price' => 350]],
        ];

        $this->postJson('/mobile/v1/fiches', $payload)->assertCreated();
        $this->postJson('/mobile/v1/fiches', $payload)->assertOk();

        $this->assertEquals(1, SimFiche::count());
        $this->assertEquals(1, SimMobileCollection::count());
    }

    public function test_resubmission_same_week_updates_lines_without_duplicates(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $mil = $this->product();
        $this->actingCollector($collector);

        $this->postJson('/mobile/v1/fiches', [
            'client_uuid' => 'uuid-semaine-1',
            'market_id' => $market->id,
            'collection_date' => now()->toDateString(),
            'items' => [['product_id' => $mil->id, 'quantity' => 100, 'retail_price' => 350]],
        ])->assertCreated();

        // nouvelle soumission la meme semaine (correction) : doit mettre a jour, pas dupliquer
        $this->postJson('/mobile/v1/fiches', [
            'client_uuid' => 'uuid-semaine-2',
            'market_id' => $market->id,
            'collection_date' => now()->toDateString(),
            'items' => [['product_id' => $mil->id, 'quantity' => 120, 'retail_price' => 360]],
        ])->assertCreated();

        $this->assertEquals(1, SimFiche::count());
        $this->assertEquals(1, SimMobileCollection::count());
        $line = SimMobileCollection::first();
        $this->assertEquals(120, (float) $line->quantity_collected);
        $this->assertEquals(360, (float) $line->retail_price);
    }

    public function test_submit_fiche_refuses_unassigned_market_and_duplicates_are_ignored(): void
    {
        $market = $this->market();
        $other = $this->market('Autre marché');
        $collector = $this->collector([$market->id]);
        $mil = $this->product();
        $this->actingCollector($collector);

        $this->postJson('/mobile/v1/fiches', [
            'client_uuid' => 'uuid-x',
            'market_id' => $other->id,
            'collection_date' => now()->toDateString(),
            'items' => [['product_id' => $mil->id, 'retail_price' => 10]],
        ])->assertForbidden();

        $this->postJson('/mobile/v1/fiches', [
            'client_uuid' => 'uuid-y',
            'market_id' => $market->id,
            'collection_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $mil->id, 'retail_price' => 10],
                ['product_id' => $mil->id, 'retail_price' => 99],
            ],
        ])->assertCreated();

        $this->assertEquals(1, SimMobileCollection::count());
    }

    public function test_markets_status_reports_week_state(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $this->actingCollector($collector);

        $response = $this->getJson('/mobile/v1/markets/status');
        $response->assertOk();
        $this->assertNull($response->json('data.0.week_status'));

        SimFiche::create([
            'collector_id' => $collector->id, 'sim_market_id' => $market->id,
            'collected_on' => now()->toDateString(), 'status' => SimFiche::STATUS_SUBMITTED, 'survey_type' => 'collecte',
        ]);

        $response = $this->getJson('/mobile/v1/markets/status');
        $this->assertEquals('submitted', $response->json('data.0.week_status'));
    }

    public function test_fiches_history_and_stats_dashboard(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $mil = $this->product('Mil souna');
        $this->actingCollector($collector);

        $fiche = SimFiche::create([
            'collector_id' => $collector->id, 'sim_market_id' => $market->id,
            'collected_on' => now()->toDateString(), 'status' => SimFiche::STATUS_VALIDATED,
            'survey_type' => 'collecte', 'reviewed_at' => now(),
        ]);
        SimMobileCollection::create([
            'collector_id' => $collector->id, 'market_id' => $market->id, 'product_id' => $mil->id,
            'price' => 350, 'retail_price' => 350, 'collection_date' => now()->toDateString(),
            'sync_status' => 'synced', 'survey_type' => 'collecte', 'fiche_id' => $fiche->id,
        ]);

        $response = $this->getJson('/mobile/v1/fiches');
        $response->assertOk();
        $this->assertEquals('validated', $response->json('data.0.status'));
        $this->assertEquals(1, $response->json('data.0.lines'));

        $stats = $this->getJson('/mobile/v1/stats/dashboard');
        $stats->assertOk();
        $this->assertEquals(1, $stats->json('data.fiches'));
        $this->assertEquals(100, $stats->json('data.synced_percent'));
        $this->assertCount(3, $stats->json('data.trends'));
    }

    public function test_notifications_include_validation_and_reminder(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $this->actingCollector($collector);

        $response = $this->getJson('/mobile/v1/notifications');
        $items = collect($response->json('data.items'));
        $this->assertTrue($items->contains('type', 'reminder'));

        $fiche = SimFiche::create([
            'collector_id' => $collector->id, 'sim_market_id' => $market->id,
            'collected_on' => now()->toDateString(), 'status' => SimFiche::STATUS_VALIDATED,
            'survey_type' => 'collecte', 'reviewed_at' => now(),
        ]);

        $response = $this->getJson('/mobile/v1/notifications');
        $items = collect($response->json('data.items'));
        $this->assertTrue($items->contains('type', 'validated'));
        $this->assertFalse($items->contains('type', 'reminder'));
        $this->assertGreaterThan(0, $response->json('data.unread'));

        $this->postJson('/mobile/v1/notifications/read')->assertOk();
        $response = $this->getJson('/mobile/v1/notifications');
        $this->assertEquals(0, $response->json('data.unread'));
    }

    public function test_update_profile(): void
    {
        $market = $this->market();
        $collector = $this->collector([$market->id]);
        $this->actingCollector($collector);

        $this->putJson('/mobile/v1/profile', ['name' => 'Nouveau Nom', 'phone' => '771234567'])->assertOk();
        $this->assertEquals('Nouveau Nom', $collector->fresh()->name);
        $this->assertEquals('771234567', $collector->fresh()->phone);
    }
}

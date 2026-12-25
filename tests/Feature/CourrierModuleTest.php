<?php

namespace Tests\Feature;

use App\Models\Courrier;
use App\Models\CourrierCirculation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourrierModuleTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        $user = User::create([
            'name' => 'Test ' . $role . ' ' . substr(md5(uniqid()), 0, 4),
            'email' => $role . substr(md5(uniqid()), 0, 6) . '@csar.test',
            'password' => bcrypt('password'),
            'is_active' => true,
            // 2FA activée : le middleware EnforceTwoFactor laisse passer
            'two_factor_enabled' => true,
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        ]);
        $user->role = $role;
        $user->save();
        return $user->refresh();
    }

    /** Numérotation automatique chronologique CSAR/CE/2026/0001. */
    public function test_numerotation_automatique_arrivee(): void
    {
        [$ordre1, $ref1] = Courrier::nextReference('arrivee');
        $this->assertSame(1, $ordre1);
        $this->assertSame('CSAR/CE/' . now()->year . '/0001', $ref1);

        Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => $ordre1, 'numero_reference' => $ref1,
            'objet' => 'Test', 'statut' => 'enregistre',
        ]);

        [$ordre2, $ref2] = Courrier::nextReference('arrivee');
        $this->assertSame(2, $ordre2);
        $this->assertStringEndsWith('/0002', $ref2);
    }

    public function test_numerotation_depart_utilise_prefixe_cs(): void
    {
        [, $ref] = Courrier::nextReference('depart');
        $this->assertStringStartsWith('CSAR/CS/', $ref);
    }

    /** Le statut global passe à « traité » seulement quand TOUTES les directions ont répondu. */
    public function test_statut_global_traite_seulement_quand_toutes_directions_ont_repondu(): void
    {
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test multi-directions', 'statut' => 'en_circulation',
        ]);

        $dtl = $courrier->circulations()->create(['direction' => 'DTL', 'statut' => 'transmis']);
        $drh = $courrier->circulations()->create(['direction' => 'DRH', 'statut' => 'transmis']);

        // La DTL répond mais pas la DRH : le courrier n'est PAS entièrement traité
        $dtl->update(['statut' => 'repondu', 'responded_at' => now()]);
        $courrier->refreshStatus();
        $this->assertSame('partiellement_traite', $courrier->fresh()->statut);

        // La DRH répond à son tour : maintenant traité
        $drh->update(['statut' => 'repondu', 'responded_at' => now()]);
        $courrier->refreshStatus();
        $this->assertSame('traite', $courrier->fresh()->statut);
    }

    /** Un courrier clôturé compte comme terminé pour le statut global. */
    public function test_circulation_cloturee_compte_comme_terminee(): void
    {
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test', 'statut' => 'en_circulation',
        ]);
        $c = $courrier->circulations()->create(['direction' => 'DTL', 'statut' => 'cloture', 'closed_at' => now()]);
        $courrier->refreshStatus();
        $this->assertSame('traite', $courrier->fresh()->statut);
    }

    /** Détection des courriers en retard : échéance passée et non traité. */
    public function test_detection_en_retard(): void
    {
        $enRetard = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Retard', 'statut' => 'en_circulation',
            'echeance' => now()->subDays(3),
        ]);
        $this->assertTrue($enRetard->isLate());

        $traite = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 2, 'numero_reference' => 'CSAR/CE/2026/0002',
            'objet' => 'OK', 'statut' => 'traite',
            'echeance' => now()->subDays(3),
        ]);
        $this->assertFalse($traite->isLate());

        $futur = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 3, 'numero_reference' => 'CSAR/CE/2026/0003',
            'objet' => 'Futur', 'statut' => 'en_circulation',
            'echeance' => now()->addDays(3),
        ]);
        $this->assertFalse($futur->isLate());
    }

    /** Enregistrement du courrier par le bureau courrier (admin). */
    public function test_admin_peut_enregistrer_courrier_arrivee(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin, 'admin')->post(route('admin.courrier.store'), [
            'type' => 'arrivee',
            'date_reception' => now()->toDateString(),
            'origine' => 'CILSS',
            'objet' => 'Invitation à la réunion régionale',
            'priorite' => 'normale',
        ]);

        $courrier = Courrier::first();
        $this->assertNotNull($courrier);
        $this->assertSame('CILSS', $courrier->origine);
        $this->assertSame('enregistre', $courrier->statut);
        $this->assertStringStartsWith('CSAR/CE/', $courrier->numero_reference);
        $this->assertDatabaseHas('courrier_events', ['courrier_id' => $courrier->id, 'action' => 'enregistrement_arrivee']);
    }

    /** Le DG transmet à plusieurs directions : une circulation par direction. */
    public function test_dg_transmet_a_plusieurs_directions_avec_instructions(): void
    {
        $dg = $this->makeUser('dg');
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test transmission', 'statut' => 'en_attente_dg',
        ]);

        $response = $this->actingAs($dg, 'dg')->post(route('dg.courrier.transmettre', $courrier->id), [
            'destinataires' => ['DTL', 'DRH', 'CCPSE'],
            'instructions' => ['a_traiter', 'pour_exploitation'],
            'instructions_particulieres' => 'Traiter en priorité avant fin du mois',
            'urgence' => '1',
        ]);

        $this->assertSame(3, $courrier->circulations()->count());
        $this->assertSame('en_circulation', $courrier->fresh()->statut);

        $dtlCirculation = $courrier->circulations()->where('direction', 'DTL')->first();
        $this->assertContains('a_traiter', $dtlCirculation->instructions);
        $this->assertContains('urgence_signalee', $dtlCirculation->instructions);
        $this->assertSame('Traiter en priorité avant fin du mois', $dtlCirculation->instructions_particulieres);
        $this->assertNotNull($dtlCirculation->instructed_at);
    }

    /** Pas de double transmission à la même direction. */
    public function test_pas_de_double_transmission_meme_direction(): void
    {
        $dg = $this->makeUser('dg');
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test', 'statut' => 'en_circulation',
        ]);
        $courrier->circulations()->create(['direction' => 'DTL', 'statut' => 'transmis']);

        $this->actingAs($dg, 'dg')->post(route('dg.courrier.transmettre', $courrier->id), [
            'destinataires' => ['DTL', 'DRH'],
        ]);

        $this->assertSame(2, $courrier->circulations()->count());
        $this->assertSame(1, $courrier->circulations()->where('direction', 'DTL')->count());
    }

    /** Circuit complet direction : accusé → en cours → réponse → clôture. */
    public function test_circuit_complet_direction(): void
    {
        $user = $this->makeUser('dtl');
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test circuit', 'statut' => 'en_circulation',
        ]);
        $circulation = $courrier->circulations()->create(['direction' => 'DTL', 'statut' => 'transmis']);

        $controller = app(\App\Http\Controllers\DirectionCourrierController::class);

        $this->actingAs($user);
        $controller->accuserReception('dtl', $circulation->id);
        $this->assertSame('accuse_reception', $circulation->fresh()->statut);
        $this->assertNotNull($circulation->fresh()->received_at);

        $controller->demarrer('dtl', $circulation->id);
        $this->assertSame('en_cours', $circulation->fresh()->statut);

        $request = \Illuminate\Http\Request::create('/', 'POST', ['response_text' => 'Mission accomplie, rapport joint']);
        $controller->repondre($request, 'dtl', $circulation->id);
        $this->assertSame('repondu', $circulation->fresh()->statut);
        $this->assertSame('traite', $courrier->fresh()->statut);

        $controller->cloturer('dtl', $circulation->id);
        $this->assertSame('cloture', $circulation->fresh()->statut);
        $this->assertNotNull($circulation->fresh()->closed_at);
    }

    /** Une direction ne voit pas les circulations d'une autre direction. */
    public function test_isolation_entre_directions(): void
    {
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test isolation', 'statut' => 'en_circulation',
        ]);
        $circulationDrh = $courrier->circulations()->create(['direction' => 'DRH', 'statut' => 'transmis']);

        $controller = app(\App\Http\Controllers\DirectionCourrierController::class);

        // La DTL tente d'accuser réception d'une circulation DRH → 404
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $controller->accuserReception('dtl', $circulationDrh->id);
    }

    /** Impossible de clôturer sans avoir déposé de compte rendu. */
    public function test_cloture_exige_compte_rendu(): void
    {
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test', 'statut' => 'en_circulation',
        ]);
        $circulation = $courrier->circulations()->create(['direction' => 'DTL', 'statut' => 'en_cours']);

        $controller = app(\App\Http\Controllers\DirectionCourrierController::class);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $controller->cloturer('dtl', $circulation->id);
    }

    /** Présentation au DG par le bureau courrier. */
    public function test_presentation_au_dg(): void
    {
        $admin = $this->makeUser('admin');
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test', 'statut' => 'enregistre',
        ]);

        $this->actingAs($admin, 'admin')->post(route('admin.courrier.presenter-dg', $courrier->id));
        $this->assertSame('en_attente_dg', $courrier->fresh()->statut);
    }

    /** Classement : le courrier classé ne peut plus être transmis. */
    public function test_courrier_classe_ne_peut_plus_etre_transmis(): void
    {
        $dg = $this->makeUser('dg');
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test', 'statut' => 'classe',
        ]);

        $response = $this->actingAs($dg, 'dg')->post(route('dg.courrier.transmettre', $courrier->id), [
            'destinataires' => ['DTL'],
        ]);
        $response->assertStatus(422);
    }

    /** Libellés des instructions traduits pour l'affichage. */
    public function test_instructions_labels(): void
    {
        $circulation = new CourrierCirculation(['instructions' => ['a_traiter', 'me_voir']]);
        $labels = $circulation->instructionsLabels();
        $this->assertContains('À traiter', $labels);
        $this->assertContains('Me voir', $labels);
    }

    /** Aucune suppression définitive : soft delete en place. */
    public function test_soft_delete_pas_de_suppression_definitive(): void
    {
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'objet' => 'Test', 'statut' => 'enregistre',
        ]);
        $courrier->delete();
        $this->assertSoftDeleted('courriers', ['id' => $courrier->id]);
        $this->assertNotNull(Courrier::withTrashed()->find($courrier->id));
    }

    /** Le DG peut transmettre a une inspection regionale et une cellule. */
    public function test_dg_transmet_a_inspection_et_cellule(): void
    {
        $dg = $this->makeUser('dg');
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'date_reception' => '2026-01-10', 'origine' => 'CILSS',
            'objet' => 'Invitation atelier SIM', 'statut' => 'en_attente_dg',
        ]);

        $response = $this->actingAs($dg, 'dg')->post(route('dg.courrier.transmettre', $courrier->id), [
            'destinataires' => ['SG', 'CT', 'DSAR', 'DRH', 'IR/DK', 'CT/COM'],
            'instructions' => ['pour_information'],
        ]);

        $response->assertRedirect();
        $this->assertSame(6, $courrier->circulations()->count());
        $this->assertNotNull($courrier->circulations()->where('direction', 'IR/DK')->first());
        $this->assertNotNull($courrier->circulations()->where('direction', 'CT/COM')->first());
    }

    /** Un inspecteur regional ne voit que les courriers de SA region. */
    public function test_inspecteur_ne_voit_que_sa_region(): void
    {
        $irDk = $this->makeUser('inspecteur');
        $irDk->courrier_code = 'IR/DK';
        $irDk->save();

        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'date_reception' => '2026-01-10', 'origine' => 'CILSS',
            'objet' => 'Test IR', 'statut' => 'en_circulation',
        ]);
        $circDk = $courrier->circulations()->create(['direction' => 'IR/DK', 'statut' => 'transmis']);
        $circTh = $courrier->circulations()->create(['direction' => 'IR/TH', 'statut' => 'transmis']);

        $this->actingAs($irDk, 'inspecteur')
            ->get(route('courrier.inspecteur.show', $circDk->id))
            ->assertOk();

        $this->actingAs($irDk, 'inspecteur')
            ->get(route('courrier.inspecteur.show', $circTh->id))
            ->assertNotFound();
    }

    /** Une cellule ne voit que les courriers de SON code. */
    public function test_cellule_ne_voit_que_son_code(): void
    {
        $ctcom = $this->makeUser('cellule');
        $ctcom->courrier_code = 'CT/COM';
        $ctcom->save();

        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'date_reception' => '2026-01-10', 'origine' => 'CILSS',
            'objet' => 'Test cellule', 'statut' => 'en_circulation',
        ]);
        $circCom = $courrier->circulations()->create(['direction' => 'CT/COM', 'statut' => 'transmis']);
        $circPca = $courrier->circulations()->create(['direction' => 'PCA', 'statut' => 'transmis']);

        $this->actingAs($ctcom, 'cellule')
            ->get(route('courrier.cellule.show', $circCom->id))
            ->assertOk();

        $this->actingAs($ctcom, 'cellule')
            ->get(route('courrier.cellule.show', $circPca->id))
            ->assertNotFound();
    }

    /** DTC n'existe pas dans l'organigramme : il ne doit etre ni destinataire ni portail. */
    public function test_dtc_n_existe_pas(): void
    {
        $this->assertNotContains('DTC', Courrier::DIRECTIONS);
        $this->assertArrayNotHasKey('DTC', Courrier::DESTINATAIRES);
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('dtc.login'));
        $this->assertArrayNotHasKey('dtc', config('auth.guards'));

        $dg = $this->makeUser('dg');
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'date_reception' => '2026-01-10', 'origine' => 'CILSS',
            'objet' => 'Test DTC', 'statut' => 'en_attente_dg',
        ]);
        $this->actingAs($dg, 'dg')->post(route('dg.courrier.transmettre', $courrier->id), ['destinataires' => ['DTC']]);
        $this->assertSame(0, $courrier->circulations()->count());
    }

    /** PCA reste un destinataire de la fiche papier (traite par le portail cellule). */
    public function test_pca_reste_destinataire_courrier(): void
    {
        $this->assertContains('PCA', Courrier::DIRECTIONS);
        $this->assertSame('cellule', Courrier::DESTINATAIRES['PCA'][2]);
    }

    /** Le circuit complet fonctionne pour une inspection regionale. */
    public function test_circuit_complet_inspecteur(): void
    {
        $irDk = $this->makeUser('inspecteur');
        $irDk->courrier_code = 'IR/DK';
        $irDk->save();

        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => 1, 'numero_reference' => 'CSAR/CE/2026/0001',
            'date_reception' => '2026-01-10', 'origine' => 'CILSS',
            'objet' => 'Test circuit IR', 'statut' => 'en_circulation',
        ]);
        $circ = $courrier->circulations()->create(['direction' => 'IR/DK', 'statut' => 'transmis']);

        $this->actingAs($irDk, 'inspecteur')->post(route('courrier.inspecteur.accuser', $circ->id))->assertRedirect();
        $this->assertSame('accuse_reception', $circ->fresh()->statut);

        $this->actingAs($irDk, 'inspecteur')->post(route('courrier.inspecteur.demarrer', $circ->id))->assertRedirect();
        $this->assertSame('en_cours', $circ->fresh()->statut);

        $this->actingAs($irDk, 'inspecteur')->post(route('courrier.inspecteur.repondre', $circ->id), [
            'response_text' => 'Compte rendu inspection Dakar',
        ])->assertRedirect();
        $this->assertSame('repondu', $circ->fresh()->statut);

        $this->actingAs($irDk, 'inspecteur')->post(route('courrier.inspecteur.cloturer', $circ->id))->assertRedirect();
        $this->assertSame('cloture', $circ->fresh()->statut);
        $this->assertSame('traite', $courrier->fresh()->statut);
    }

    private function circulationPour(string $direction): \App\Models\CourrierCirculation
    {
        static $n = 100;
        $n++;
        $courrier = Courrier::create([
            'type' => 'arrivee', 'numero_ordre' => $n, 'numero_reference' => 'CSAR/CE/2026/' . str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'date_reception' => '2026-01-10', 'origine' => 'CILSS',
            'objet' => 'Test ' . $direction, 'statut' => 'en_circulation',
        ]);

        return $courrier->circulations()->create(['direction' => $direction, 'statut' => 'transmis']);
    }

    /** Un inspecteur sans rattachement regional ne voit AUCUN courrier (jamais tout le portail). */
    public function test_inspecteur_sans_region_ne_voit_rien(): void
    {
        $ir = $this->makeUser('inspecteur');
        $circ = $this->circulationPour('IR/DK');

        $this->actingAs($ir, 'inspecteur')->get(route('courrier.inspecteur.index'))
            ->assertOk()->assertDontSee('CSAR/CE/2026/0101')->assertSee('aucune région ou cellule');
        $this->actingAs($ir, 'inspecteur')->get(route('courrier.inspecteur.show', $circ->id))->assertNotFound();
    }

    /** Un code obsolete ou d'un autre portail (ex. cellule sur le portail inspecteur) ne donne aucun acces. */
    public function test_code_obsolete_ou_autre_portail_ne_voit_rien(): void
    {
        $ir = $this->makeUser('inspecteur');
        $ir->courrier_code = 'CAI';
        $ir->save();
        $circ = $this->circulationPour('IR/DK');

        $this->actingAs($ir, 'inspecteur')->get(route('courrier.inspecteur.show', $circ->id))->assertNotFound();

        $cellule = $this->makeUser('cellule');
        $cellule->courrier_code = 'ANCIEN_CODE';
        $cellule->save();
        $circCai = $this->circulationPour('CAI');

        $this->actingAs($cellule, 'cellule')->get(route('courrier.cellule.show', $circCai->id))->assertNotFound();
    }

    /** L'admin connecte en supervision voit l'ensemble des courriers du portail partage. */
    public function test_admin_supervision_voit_tout_le_portail_inspecteur(): void
    {
        $admin = $this->makeUser('admin');
        $dk = $this->circulationPour('IR/DK');
        $th = $this->circulationPour('IR/TH');

        $this->actingAs($admin, 'admin')->get(route('courrier.inspecteur.show', $dk->id))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('courrier.inspecteur.show', $th->id))->assertOk();
    }

    /** CPM a son propre portail : le courrier transmis a CPM doit y etre visible. */
    public function test_cpm_voit_son_courrier_dans_son_portail(): void
    {
        $cpm = $this->makeUser('cpm');
        $circ = $this->circulationPour('CPM');
        $autre = $this->circulationPour('SG');

        $this->actingAs($cpm, 'cpm')->get(route('courrier.cpm.show', $circ->id))->assertOk();
        $this->actingAs($cpm, 'cpm')->get(route('courrier.cpm.show', $autre->id))->assertNotFound();
    }

    /** Le referentiel est coherent : liste, groupes et portails (routes) existent. */
    public function test_referentiel_destinataires_coherent(): void
    {
        $this->assertSame(array_keys(Courrier::DESTINATAIRES), Courrier::DIRECTIONS);
        $this->assertSame('Kolda', explode(' de ', Courrier::DESTINATAIRES['IR/KD'][0])[1]);
        $this->assertSame('Kédougou', explode(' de ', Courrier::DESTINATAIRES['IR/KG'][0])[1]);

        foreach (Courrier::DESTINATAIRES as $code => [$label, $groupe, $portail]) {
            $this->assertArrayHasKey($groupe, Courrier::GROUPES, "groupe inconnu pour {$code}");
            if ($portail !== null) {
                $this->assertTrue(\Illuminate\Support\Facades\Route::has("courrier.{$portail}.index"), "pas de portail courrier pour {$code} ({$portail})");
            }
        }

        foreach (['AC', 'CPM', 'CCG', 'CI', 'CAI', 'CT/COM', 'CT/J', 'PCA', 'DELEGUE_PERSONNEL', 'SYNDICAT', 'BUREAU_COURRIER'] as $code) {
            $this->assertContains($code, Courrier::DIRECTIONS, "{$code} (fiche papier) absent du referentiel");
        }
    }
}


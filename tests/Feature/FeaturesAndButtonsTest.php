<?php

namespace Tests\Feature;

use App\Jobs\GenererFicheTracabilite;
use App\Models\Campagne;
use App\Models\Lot;
use App\Models\Parcelle;
use App\Models\Recolte;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesAgroContext;
use Tests\TestCase;

class FeaturesAndButtonsTest extends TestCase
{
    use CreatesAgroContext, RefreshDatabase;

    public function test_un_responsable_peut_supprimer_une_recolte_non_affectee(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        $recolte = $this->recolte($expl, 300);

        $this->actingAs($resp)->delete(route('recoltes.destroy', $recolte))
            ->assertRedirect(route('recoltes.index'))
            ->assertSessionHas('succes');

        $this->assertDatabaseMissing('recoltes', ['id' => $recolte->id]);
    }

    public function test_un_responsable_ne_peut_pas_supprimer_une_recolte_affectee(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        $recolte = $this->recolte($expl, 300);

        // Affecter 100 kg à un lot
        $this->actingAs($resp)->post(route('lots.store'), [
            'lignes' => [['recolte_id' => $recolte->id, 'quantite_kg' => 100]],
        ]);

        $this->actingAs($resp)->delete(route('recoltes.destroy', $recolte))
            ->assertSessionHasErrors(['regle']);

        $this->assertDatabaseHas('recoltes', ['id' => $recolte->id]);
    }

    public function test_un_technicien_ne_peut_pas_supprimer_une_recolte(): void
    {
        [$expl, $tech] = $this->contexte('technicien');
        $recolte = $this->recolte($expl, 300);

        $this->actingAs($tech)->delete(route('recoltes.destroy', $recolte))
            ->assertForbidden();

        $this->assertDatabaseHas('recoltes', ['id' => $recolte->id]);
    }

    public function test_filtrer_parcelles_par_etat(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        Parcelle::factory()->create(['exploitation_id' => $expl->id, 'nom' => 'Parcelle Nord', 'etat' => 'productive']);
        Parcelle::factory()->create(['exploitation_id' => $expl->id, 'nom' => 'Parcelle Sud', 'etat' => 'en_repos']);

        $response = $this->actingAs($resp)->get(route('parcelles.index', ['etat' => 'productive']));
        $response->assertOk();
        $response->assertSee('Parcelle Nord');
        $response->assertDontSee('Parcelle Sud');
    }

    public function test_filtrer_campagnes_par_statut(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        Campagne::factory()->create(['exploitation_id' => $expl->id, 'libelle' => 'Campagne Active', 'statut' => 'en_cours']);
        Campagne::factory()->create(['exploitation_id' => $expl->id, 'libelle' => 'Campagne Terminee', 'statut' => 'cloturee']);

        $response = $this->actingAs($resp)->get(route('campagnes.index', ['statut' => 'en_cours']));
        $response->assertOk();
        $response->assertSee('Campagne Active');
        $response->assertDontSee('Campagne Terminee');
    }

    public function test_filtrer_recoltes_par_calibre(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        $campagne = $this->campagneEnCours($expl);

        Recolte::factory()->create([
            'exploitation_id' => $expl->id,
            'campagne_id' => $campagne->id,
            'calibre' => 'gros',
            'quantite_kg' => 120,
        ]);
        Recolte::factory()->create([
            'exploitation_id' => $expl->id,
            'campagne_id' => $campagne->id,
            'calibre' => 'petit',
            'quantite_kg' => 80,
        ]);

        $response = $this->actingAs($resp)->get(route('recoltes.index', ['calibre' => 'gros']));
        $response->assertOk();
        $response->assertSee('120.00');
        $response->assertDontSee('80.00');
    }

    public function test_apercu_fiche_tracabilite_en_ligne(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        $recolte = $this->recolte($expl, 500);

        // Composer un lot
        $this->actingAs($resp)->post(route('lots.store'), [
            'lignes' => [['recolte_id' => $recolte->id, 'quantite_kg' => 200]],
        ]);

        $lot = Lot::first();

        // Clôturer le lot
        $this->actingAs($resp)->post(route('lots.cloturer', $lot));

        // Générer la fiche
        GenererFicheTracabilite::dispatchSync($lot);

        // Télécharger
        $this->actingAs($resp)->get(route('lots.fiche.telecharger', $lot))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename='.$lot->code.'.html');

        // Aperçu direct / impression
        $this->actingAs($resp)->get(route('lots.fiche.telecharger', ['lot' => $lot, 'apercu' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'text/html; charset=utf-8')
            ->assertHeader('content-disposition', 'inline; filename="'.$lot->code.'.html"');
    }

    public function test_page_nouvelle_activite_affiche_le_formulaire(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        $campagne = $this->campagneEnCours($expl);

        $this->actingAs($resp)
            ->get(route('activites.create'))
            ->assertOk()
            ->assertSee('Nouvelle activité')
            ->assertSee($campagne->libelle);
    }

    public function test_responsable_peut_enregistrer_une_activite(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        $campagne = $this->campagneEnCours($expl);

        $this->actingAs($resp)
            ->post(route('activites.store'), [
                'campagne_id' => $campagne->id,
                'type' => 'traitement',
                'date' => now()->toDateString(),
                'description' => 'Traitement préventif des litchis',
                'cout' => 12500,
            ])
            ->assertRedirect(route('activites.index'))
            ->assertSessionHas('succes');

        $this->assertDatabaseHas('activites', [
            'exploitation_id' => $expl->id,
            'campagne_id' => $campagne->id,
            'type' => 'traitement',
            'description' => 'Traitement préventif des litchis',
        ]);
    }

    public function test_page_nouvelle_parcelle_affiche_le_formulaire(): void
    {
        [$expl, $resp] = $this->contexte('responsable');

        $this->actingAs($resp)
            ->get(route('parcelles.create'))
            ->assertOk()
            ->assertSee('Nouvelle parcelle');
    }

    public function test_responsable_peut_creer_une_parcelle(): void
    {
        [$expl, $resp] = $this->contexte('responsable');

        $this->actingAs($resp)
            ->post(route('parcelles.store'), [
                'code' => 'TEST-P01',
                'nom' => 'Parcelle Test',
                'variete' => 'Mauritius',
                'superficie_ha' => 3.25,
                'localisation' => 'Zone Nord',
                'etat' => 'productive',
                'date_creation' => now()->toDateString(),
            ])
            ->assertRedirect(route('parcelles.index'))
            ->assertSessionHas('succes');

        $this->assertDatabaseHas('parcelles', [
            'exploitation_id' => $expl->id,
            'code' => 'TEST-P01',
            'nom' => 'Parcelle Test',
        ]);
    }

    public function test_page_nouvelle_campagne_affiche_le_formulaire(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        $parcelle = Parcelle::factory()->create(['exploitation_id' => $expl->id]);

        $this->actingAs($resp)
            ->get(route('campagnes.create'))
            ->assertOk()
            ->assertSee('Nouvelle campagne')
            ->assertSee($parcelle->code);
    }

    public function test_responsable_peut_creer_une_campagne(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        $parcelle = Parcelle::factory()->create(['exploitation_id' => $expl->id]);

        $this->actingAs($resp)
            ->post(route('campagnes.store'), [
                'parcelle_id' => $parcelle->id,
                'libelle' => 'Campagne 2026-2027',
                'date_debut' => '2026-11-01',
                'date_fin_prevue' => '2027-02-28',
                'statut' => Campagne::EN_COURS,
            ])
            ->assertRedirect(route('campagnes.index'))
            ->assertSessionHas('succes');

        $this->assertDatabaseHas('campagnes', [
            'exploitation_id' => $expl->id,
            'parcelle_id' => $parcelle->id,
            'libelle' => 'Campagne 2026-2027',
            'statut' => Campagne::EN_COURS,
        ]);
    }

    public function test_responsable_peut_afficher_la_synthese_ia_du_lot(): void
    {
        [$expl, $resp] = $this->contexte('responsable');

        $lot = Lot::factory()->create([
            'exploitation_id' => $expl->id,
            'poids_total_kg' => 200,
            'qualite' => 'standard',
        ]);

        $this->actingAs($resp)
            ->get(route('lots.predictions', $lot))
            ->assertOk()
            ->assertSee('Prédictions du lot')
            ->assertSee('Revenus potentiels')
            ->assertSee('Décision recommandée');
    }

    public function test_predictions_ia_sont_limitees_a_lexploitation(): void
    {
        [$expl, $resp] = $this->contexte('responsable');
        [$otherExpl] = $this->contexte('responsable');

        $lot = Lot::factory()->create([
            'exploitation_id' => $otherExpl->id,
            'poids_total_kg' => 300,
            'qualite' => 'extra',
        ]);

        $this->actingAs($resp)
            ->get(route('lots.predictions', $lot))
            ->assertNotFound();
    }
}

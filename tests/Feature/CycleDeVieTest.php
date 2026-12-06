<?php

namespace Tests\Feature;

use App\Enums\StatutDemande;
use App\Models\Demande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CycleDeVieTest extends TestCase
{
    use RefreshDatabase;

    private function changer(Demande $d, array $corps)
    {
        return $this->patchJson("/api/demandes/{$d->id}/statut", $corps);
    }

    public function test_parcours_nominal_jusqu_a_la_validation(): void
    {
        $d = Demande::factory()->create();

        $this->changer($d, ['statut' => 'en_cours'])->assertOk()->assertJsonPath('demande.statut', 'en_cours');
        $this->changer($d, ['statut' => 'validee'])->assertOk()->assertJsonPath('demande.statut', 'validee');

        $this->assertSame(StatutDemande::Validee, $d->fresh()->statut);
    }

    public function test_rejet_motive_depuis_en_cours(): void
    {
        $d = Demande::factory()->create(['statut' => StatutDemande::EnCours]);

        $this->changer($d, ['statut' => 'rejetee', 'motif_rejet' => 'Pièce justificative illisible'])
            ->assertOk()
            ->assertJsonPath('demande.statut', 'rejetee')
            ->assertJsonPath('demande.motif_rejet', 'Pièce justificative illisible');
    }

    public function test_un_rejet_sans_motif_est_refuse(): void
    {
        $d = Demande::factory()->create(['statut' => StatutDemande::EnCours]);

        foreach ([[], ['motif_rejet' => ''], ['motif_rejet' => null]] as $extra) {
            $this->changer($d, ['statut' => 'rejetee'] + $extra)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('motif_rejet');
        }
        $this->assertSame(StatutDemande::EnCours, $d->fresh()->statut);
    }

    public function test_un_motif_n_est_accepte_que_pour_un_rejet(): void
    {
        $d = Demande::factory()->create();

        $this->changer($d, ['statut' => 'en_cours', 'motif_rejet' => 'inutile'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('motif_rejet');
    }

    public function test_on_ne_peut_pas_sauter_d_etape(): void
    {
        $d = Demande::factory()->create();

        foreach (['validee', 'deposee'] as $cible) {
            $this->changer($d, ['statut' => $cible])->assertStatus(409)->assertJsonStructure(['message']);
        }
        $this->changer($d, ['statut' => 'rejetee', 'motif_rejet' => 'x'])->assertStatus(409);

        $this->assertSame(StatutDemande::Deposee, $d->fresh()->statut);
    }

    public function test_on_ne_peut_pas_revenir_en_arriere(): void
    {
        $d = Demande::factory()->create(['statut' => StatutDemande::EnCours]);

        $this->changer($d, ['statut' => 'deposee'])->assertStatus(409);
    }

    public function test_une_demande_validee_ou_rejetee_ne_change_plus(): void
    {
        foreach ([StatutDemande::Validee, StatutDemande::Rejetee] as $final) {
            $d = Demande::factory()->create(['statut' => $final, 'motif_rejet' => $final === StatutDemande::Rejetee ? 'motif' : null]);

            foreach (['en_cours', 'validee', 'deposee'] as $cible) {
                $this->changer($d, ['statut' => $cible])
                    ->assertStatus(409)
                    ->assertJsonPath('message', fn ($m) => str_contains($m, 'ne peut plus changer'));
            }
            $this->changer($d, ['statut' => 'rejetee', 'motif_rejet' => 'autre'])->assertStatus(409);

            $this->assertSame($final, $d->fresh()->statut);
        }
    }

    public function test_statut_invalide_ou_absent_est_refuse(): void
    {
        $d = Demande::factory()->create();

        $this->changer($d, [])->assertUnprocessable()->assertJsonValidationErrors('statut');
        $this->changer($d, ['statut' => 'termine'])->assertUnprocessable()->assertJsonValidationErrors('statut');
    }

    public function test_changer_le_statut_d_une_demande_inexistante_renvoie_404(): void
    {
        $this->patchJson('/api/demandes/999/statut', ['statut' => 'en_cours'])
            ->assertNotFound()
            ->assertJsonPath('message', 'Demande introuvable.');
    }
}

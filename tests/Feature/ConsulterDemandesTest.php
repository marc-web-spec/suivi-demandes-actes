<?php

namespace Tests\Feature;

use App\Enums\StatutDemande;
use App\Models\Demande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsulterDemandesTest extends TestCase
{
    use RefreshDatabase;

    public function test_liste_de_la_plus_recente_a_la_plus_ancienne(): void
    {
        $ancienne = Demande::factory()->create(['npi' => '1111111111', 'created_at' => now()->subDays(3)]);
        $recente = Demande::factory()->create(['npi' => '1111111111', 'created_at' => now()]);
        $milieu = Demande::factory()->create(['npi' => '1111111111', 'created_at' => now()->subDay()]);

        $this->getJson('/api/usagers/1111111111/demandes')
            ->assertOk()
            ->assertJsonPath('data.*.id', [$recente->id, $milieu->id, $ancienne->id]);
    }

    public function test_ne_renvoie_que_les_demandes_de_l_usager(): void
    {
        Demande::factory()->count(2)->create(['npi' => '1111111111']);
        Demande::factory()->count(3)->create(['npi' => '2222222222']);

        $this->getJson('/api/usagers/1111111111/demandes')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_filtre_facultatif_par_statut(): void
    {
        Demande::factory()->create(['npi' => '1111111111', 'statut' => StatutDemande::Deposee]);
        Demande::factory()->create(['npi' => '1111111111', 'statut' => StatutDemande::Validee]);
        Demande::factory()->create(['npi' => '1111111111', 'statut' => StatutDemande::Validee]);

        $this->getJson('/api/usagers/1111111111/demandes?statut=validee')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['statut' => 'deposee']);

        $this->getJson('/api/usagers/1111111111/demandes')->assertJsonCount(3, 'data');
    }

    public function test_statut_inconnu_ou_npi_invalide_sont_refuses(): void
    {
        $this->getJson('/api/usagers/1111111111/demandes?statut=termine')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('statut');

        $this->getJson('/api/usagers/123/demandes')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('npi');
    }

    public function test_usager_sans_demande_renvoie_une_liste_vide(): void
    {
        $this->getJson('/api/usagers/9999999999/demandes')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_pagination_a_20_demandes_par_page(): void
    {
        Demande::factory()->count(25)->create(['npi' => '1111111111']);

        $this->getJson('/api/usagers/1111111111/demandes')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/usagers/1111111111/demandes?page=2')->assertJsonCount(5, 'data');
    }

    public function test_demande_inexistante_renvoie_404_clair(): void
    {
        $this->getJson('/api/demandes/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Demande introuvable.');
    }
}

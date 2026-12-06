<?php

namespace Tests\Feature;

use App\Enums\StatutDemande;
use App\Models\Demande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatistiquesTest extends TestCase
{
    use RefreshDatabase;

    public function test_compte_les_demandes_par_statut_avec_zero_par_defaut(): void
    {
        Demande::factory()->count(2)->create(['statut' => StatutDemande::Deposee]);
        Demande::factory()->create(['statut' => StatutDemande::Validee]);

        $this->getJson('/api/demandes/statistiques')
            ->assertOk()
            ->assertExactJson([
                'total' => 3,
                'par_statut' => ['deposee' => 2, 'en_cours' => 0, 'validee' => 1, 'rejetee' => 0],
            ]);
    }

    public function test_peut_se_limiter_a_un_usager(): void
    {
        Demande::factory()->count(2)->create(['npi' => '1111111111']);
        Demande::factory()->count(4)->create(['npi' => '2222222222']);

        $this->getJson('/api/demandes/statistiques?npi=1111111111')
            ->assertOk()
            ->assertJsonPath('total', 2);
    }

    public function test_npi_invalide_est_refuse(): void
    {
        $this->getJson('/api/demandes/statistiques?npi=12')->assertUnprocessable();
    }
}

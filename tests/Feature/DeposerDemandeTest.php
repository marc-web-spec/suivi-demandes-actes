<?php

namespace Tests\Feature;

use App\Models\Demande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeposerDemandeTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'npi' => '1234567890',
            'type_acte' => 'acte_de_naissance',
            'nombre_copies' => 2,
        ], $surcharge);
    }

    public function test_depot_valide_cree_une_demande_au_statut_deposee(): void
    {
        $this->postJson('/api/demandes', $this->donnees())
            ->assertCreated()
            ->assertJsonPath('demande.statut', 'deposee')
            ->assertJsonPath('demande.npi', '1234567890')
            ->assertJsonStructure(['message', 'demande' => ['id', 'npi', 'type_acte', 'nombre_copies', 'statut']]);

        $this->assertDatabaseCount('demandes', 1);
    }

    public function test_les_trois_types_d_acte_sont_acceptes(): void
    {
        foreach (['acte_de_naissance', 'casier_judiciaire', 'certificat_de_residence'] as $type) {
            $this->postJson('/api/demandes', $this->donnees(['type_acte' => $type]))->assertCreated();
        }
    }

    public function test_un_statut_envoye_par_le_client_est_ignore(): void
    {
        $this->postJson('/api/demandes', $this->donnees(['statut' => 'validee']))
            ->assertCreated()
            ->assertJsonPath('demande.statut', 'deposee');
    }

    public function test_npi_doit_avoir_exactement_10_chiffres(): void
    {
        foreach (['123456789', '12345678901', 'abcdefghij', '12345 7890'] as $npi) {
            $this->postJson('/api/demandes', $this->donnees(['npi' => $npi]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('npi');
        }
        $this->assertDatabaseCount('demandes', 0);
    }

    public function test_type_d_acte_inconnu_est_refuse(): void
    {
        $this->postJson('/api/demandes', $this->donnees(['type_acte' => 'permis']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type_acte');
    }

    public function test_nombre_de_copies_doit_etre_entre_1_et_5(): void
    {
        foreach ([0, 6, -1, 'deux', 1.5] as $copies) {
            $this->postJson('/api/demandes', $this->donnees(['nombre_copies' => $copies]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('nombre_copies');
        }
        foreach ([1, 5] as $copies) {
            $this->postJson('/api/demandes', $this->donnees(['nombre_copies' => $copies]))->assertCreated();
        }
    }

    public function test_champs_manquants_renvoient_des_messages_clairs(): void
    {
        $this->postJson('/api/demandes', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['npi', 'type_acte', 'nombre_copies'])
            ->assertJsonPath('errors.npi.0', 'Le NPI est obligatoire.');
    }

    public function test_l_api_repond_en_json_meme_sans_en_tete_accept(): void
    {
        $this->post('/api/demandes', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('npi');
    }
}

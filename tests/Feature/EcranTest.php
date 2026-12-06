<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EcranTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_ecran_propose_depot_consultation_et_traitement(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Déposer une demande', false)
            ->assertSee('Demandes d\'un usager', false)
            ->assertSee('Prendre en charge', false)
            ->assertSee('Confirmer le rejet', false);
    }
}

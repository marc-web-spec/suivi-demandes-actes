<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EcranTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_ecran_de_consultation_s_affiche(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Suivi des demandes', false);
    }
}

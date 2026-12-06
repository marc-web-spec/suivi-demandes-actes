<?php

namespace Tests\Unit;

use App\Enums\StatutDemande;
use PHPUnit\Framework\TestCase;

class StatutDemandeTest extends TestCase
{
    public function test_transitions_autorisees_depuis_chaque_statut(): void
    {
        $this->assertSame([StatutDemande::EnCours], StatutDemande::Deposee->transitionsPossibles());
        $this->assertSame([StatutDemande::Validee, StatutDemande::Rejetee], StatutDemande::EnCours->transitionsPossibles());
        $this->assertSame([], StatutDemande::Validee->transitionsPossibles());
        $this->assertSame([], StatutDemande::Rejetee->transitionsPossibles());
    }

    public function test_peut_passer_a_refuse_les_sauts_et_les_retours(): void
    {
        $this->assertTrue(StatutDemande::Deposee->peutPasserA(StatutDemande::EnCours));
        $this->assertFalse(StatutDemande::Deposee->peutPasserA(StatutDemande::Validee));
        $this->assertFalse(StatutDemande::EnCours->peutPasserA(StatutDemande::Deposee));
        $this->assertFalse(StatutDemande::EnCours->peutPasserA(StatutDemande::EnCours));
    }

    public function test_seuls_validee_et_rejetee_sont_finaux(): void
    {
        $this->assertFalse(StatutDemande::Deposee->estFinal());
        $this->assertFalse(StatutDemande::EnCours->estFinal());
        $this->assertTrue(StatutDemande::Validee->estFinal());
        $this->assertTrue(StatutDemande::Rejetee->estFinal());
    }
}

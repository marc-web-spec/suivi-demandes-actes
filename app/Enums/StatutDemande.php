<?php

namespace App\Enums;

/**
 * Cycle de vie : deposee -> en_cours -> validee | rejetee.
 * Les statuts validee et rejetee sont finaux.
 */
enum StatutDemande: string
{
    case Deposee = 'deposee';
    case EnCours = 'en_cours';
    case Validee = 'validee';
    case Rejetee = 'rejetee';

    /** @return list<self> */
    public function transitionsPossibles(): array
    {
        return match ($this) {
            self::Deposee => [self::EnCours],
            self::EnCours => [self::Validee, self::Rejetee],
            self::Validee, self::Rejetee => [],
        };
    }

    public function peutPasserA(self $cible): bool
    {
        return in_array($cible, $this->transitionsPossibles(), true);
    }

    public function estFinal(): bool
    {
        return $this->transitionsPossibles() === [];
    }
}

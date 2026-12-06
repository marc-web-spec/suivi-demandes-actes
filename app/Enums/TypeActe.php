<?php

namespace App\Enums;

enum TypeActe: string
{
    case ActeDeNaissance = 'acte_de_naissance';
    case CasierJudiciaire = 'casier_judiciaire';
    case CertificatDeResidence = 'certificat_de_residence';
}

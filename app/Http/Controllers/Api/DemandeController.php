<?php

namespace App\Http\Controllers\Api;

use App\Models\Demande;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class DemandeController extends Controller
{
    //

    public function store(Request $request)
{
    $donnees = $request->validate([
        'npi' => ['required', 'digits:10'],
        'type_acte' => [
            'required',
            'in:acte_de_naissance,casier_judiciaire,certificat_de_residence'
        ],
        'nombre_copies' => ['required', 'integer', 'between:1,5'],
    ]);

    $demande = Demande::create($donnees);

    return response()->json([
        'message' => 'Demande enregistrée avec succès.',
        'demande' => $demande
    ], 201);
}


}

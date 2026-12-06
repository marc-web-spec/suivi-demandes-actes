<?php

use App\Http\Controllers\Api\DemandeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/demandes', [DemandeController::class, 'store']);
Route::get('/demandes/statistiques', [DemandeController::class, 'statistiques']);
Route::get('/demandes/{demande}', [DemandeController::class, 'show'])->whereNumber('demande');
Route::patch('/demandes/{demande}/statut', [DemandeController::class, 'changerStatut'])->whereNumber('demande');
Route::get('/usagers/{npi}/demandes', [DemandeController::class, 'indexParUsager']);

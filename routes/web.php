<?php

use Illuminate\Support\Facades\Route;

// Écran simple : liste des demandes d'un usager (consomme l'API).
Route::view('/', 'demandes');

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Demande extends Model
{
    protected $fillable = [
        'npi',
        'type_acte',
        'nombre_copies',
        'statut',
        'motif_rejet',
    ];
}
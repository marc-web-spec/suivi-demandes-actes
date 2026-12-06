<?php

namespace Database\Factories;

use App\Enums\StatutDemande;
use App\Enums\TypeActe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Demande> */
class DemandeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'npi' => fake()->numerify('##########'),
            'type_acte' => fake()->randomElement(TypeActe::cases()),
            'nombre_copies' => fake()->numberBetween(1, 5),
            'statut' => StatutDemande::Deposee,
        ];
    }
}

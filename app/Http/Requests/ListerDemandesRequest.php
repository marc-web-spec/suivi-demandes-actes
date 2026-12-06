<?php

namespace App\Http\Requests;

use App\Enums\StatutDemande;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListerDemandesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Le NPI vient de l'URL : on le valide comme un champ ordinaire.
        $this->merge(['npi' => $this->route('npi')]);
    }

    public function rules(): array
    {
        return [
            'npi' => ['required', 'string', 'digits:10'],
            'statut' => ['nullable', Rule::enum(StatutDemande::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'npi.digits' => 'Le NPI doit comporter exactement 10 chiffres.',
            'statut.enum' => 'Le statut doit être : deposee, en_cours, validee ou rejetee.',
            'page.integer' => 'Le numéro de page doit être un entier.',
            'page.min' => 'Le numéro de page doit être supérieur ou égal à 1.',
        ];
    }
}

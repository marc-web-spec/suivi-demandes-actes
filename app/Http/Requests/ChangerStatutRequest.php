<?php

namespace App\Http\Requests;

use App\Enums\StatutDemande;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangerStatutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'statut' => ['required', Rule::enum(StatutDemande::class)],
            'motif_rejet' => [
                'required_if:statut,rejetee',
                'prohibited_unless:statut,rejetee',
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'statut.required' => 'Le nouveau statut est obligatoire.',
            'statut.enum' => 'Le statut doit être : deposee, en_cours, validee ou rejetee.',
            'motif_rejet.required_if' => 'Un rejet doit toujours être motivé : renseignez motif_rejet.',
            'motif_rejet.prohibited_unless' => 'Le motif de rejet n\'est accepté que pour un rejet.',
            'motif_rejet.max' => 'Le motif de rejet ne doit pas dépasser 1000 caractères.',
        ];
    }
}

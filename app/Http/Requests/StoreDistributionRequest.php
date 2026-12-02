<?php

namespace App\Http\Requests;

use App\Models\DistributionAliment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', DistributionAliment::class);
    }

    public function rules(): array
    {
        $ferme = $this->user()->exploitation_id;

        return [
            'bande_id' => [
                'required', 'integer',
                Rule::exists('bandes_elevage', 'id')
                    ->where('exploitation_id', $ferme)
                    ->where('statut', 'en_cours'),
            ],
            'intrant_id' => [
                'required', 'integer',
                Rule::exists('intrants', 'id')
                    ->where('exploitation_id', $ferme)
                    ->where('categorie', 'aliment'),
            ],
            'date_distribution' => ['required', 'date', 'before_or_equal:today'],
            'quantite' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,3'],
            'observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bande_id.exists' => 'Choisissez une bande en cours de votre exploitation.',
            'intrant_id.exists' => 'Choisissez un intrant de catégorie aliment de votre exploitation.',
            'date_distribution.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
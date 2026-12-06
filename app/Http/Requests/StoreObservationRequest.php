<?php

namespace App\Http\Requests;

use App\Models\ObservationSanitaire;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreObservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ObservationSanitaire::class);
    }

    public function rules(): array
    {
        return [
            'bande_id' => [
                'required', 'integer',
                Rule::exists('bandes_elevage', 'id')
                    ->where('exploitation_id', $this->user()->exploitation_id)
                    ->where('statut', 'en_cours'),
            ],
            'date_observation' => ['required', 'date', 'before_or_equal:today'],
            'contenu_observation' => ['required', 'string', 'min:3', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bande_id.exists' => 'Choisissez une bande en cours de votre exploitation.',
            'date_observation.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
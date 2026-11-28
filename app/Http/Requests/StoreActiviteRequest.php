<?php

namespace App\Http\Requests;

use App\Models\Activite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActiviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Activite::class);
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
            'type' => ['required', Rule::in(array_keys(Activite::TYPES))],
            'date_activite' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bande_id.exists' => 'Choisissez une bande en cours de votre exploitation.',
            'date_activite.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
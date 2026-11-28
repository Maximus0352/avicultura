<?php

namespace App\Http\Requests;

use App\Models\Mortalite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMortaliteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Mortalite::class);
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
            'date_mortalite' => ['required', 'date', 'before_or_equal:today'],
            'quantite' => ['required', 'integer', 'min:1', 'max:1000000'],
            'motif' => ['required', Rule::in(array_keys(Mortalite::MOTIFS))],
            'observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bande_id.exists' => 'Choisissez une bande en cours de votre exploitation.',
            'date_mortalite.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
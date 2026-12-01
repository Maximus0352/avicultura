<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMouvementRequest extends FormRequest
{
    public const TYPES = ['entree', 'sortie', 'ajustement_hausse', 'ajustement_baisse'];

    public function authorize(): bool
    {
        $utilisateur = $this->user();

        if (! $utilisateur->can('mouvementer', $this->route('intrant'))) {
            return false;
        }

        return $utilisateur->estResponsable() || $this->input('type') === 'sortie';
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(self::TYPES)],
            'quantite' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,3'],
            'motif' => [
                Rule::requiredIf(fn () => str_starts_with((string) $this->input('type'), 'ajustement')),
                'nullable', 'string', 'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'motif.required' => 'Le motif est obligatoire pour un ajustement.',
        ];
    }
}
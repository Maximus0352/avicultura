<?php

namespace App\Http\Requests;

use App\Models\Pesee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeseeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Pesee::class);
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
            'date_pesee' => ['required', 'date', 'before_or_equal:today'],
            'nombre_sujets' => ['required', 'integer', 'min:1', 'max:1000000'],
            'poids_moyen' => ['required', 'numeric', 'gt:0', 'max:20', 'decimal:0,3'],
            'observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bande_id.exists' => 'Choisissez une bande en cours de votre exploitation.',
            'date_pesee.before_or_equal' => 'La date ne peut pas être dans le futur.',
            'poids_moyen.max' => 'Le poids moyen ne peut pas dépasser 20 kg par sujet.',
        ];
    }
}
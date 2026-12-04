<?php

namespace App\Http\Requests;

use App\Models\Vente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Vente::class);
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
            'date_vente' => ['required', 'date', 'before_or_equal:today'],
            'nombre_sujets' => ['required', 'integer', 'min:1', 'max:1000000'],
            'montant_total' => ['required', 'numeric', 'gt:0', 'max:100000000000', 'decimal:0,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'bande_id.exists' => 'Choisissez une bande en cours de votre exploitation.',
            'date_vente.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
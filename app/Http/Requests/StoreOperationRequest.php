<?php

namespace App\Http\Requests;

use App\Models\OperationFinanciere;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOperationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', OperationFinanciere::class);
    }

    public function rules(): array
    {
        $ferme = $this->user()->exploitation_id;

        return [
            'type' => ['required', Rule::in(['depense', 'recette'])],
            'categorie' => [
                'required',
                $this->input('type') === 'recette'
                    ? Rule::in(['autre'])
                    : Rule::in(array_keys(OperationFinanciere::CATEGORIES_DEPENSE)),
            ],
            'montant' => ['required', 'numeric', 'gt:0', 'max:100000000000', 'decimal:0,2'],
            'date_operation' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:1000'],
            'bande_id' => [
                'nullable', 'integer',
                Rule::exists('bandes_elevage', 'id')
                    ->where('exploitation_id', $ferme)
                    ->where('statut', '<>', 'annulee'),
            ],
            'activite_id' => [
                'nullable', 'integer',
                Rule::exists('activites', 'id')->where('exploitation_id', $ferme),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'categorie.in' => 'Catégorie invalide (une recette manuelle est de catégorie « autre » ; les ventes créent leur recette automatiquement).',
            'date_operation.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
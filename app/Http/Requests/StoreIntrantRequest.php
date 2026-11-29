<?php

namespace App\Http\Requests;

use App\Models\Intrant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIntrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Intrant::class);
    }

    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'categorie' => ['required', Rule::in(array_keys(Intrant::CATEGORIES))],
            'unite' => ['required', Rule::in(array_keys(Intrant::UNITES))],
            'seuil_critique' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,3'],
            'prix_unitaire' => ['required', 'numeric', 'min:0', 'max:1000000000', 'decimal:0,2'],
            'stock_initial' => ['nullable', 'numeric', 'min:0', 'max:1000000', 'decimal:0,3'],
        ];
    }
}
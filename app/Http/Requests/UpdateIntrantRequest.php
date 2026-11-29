<?php

namespace App\Http\Requests;

use App\Models\Intrant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIntrantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('intrant'));
    }

    public function rules(): array
    {
        $regles = [
            'nom' => ['required', 'string', 'max:255'],
            'seuil_critique' => ['required', 'numeric', 'min:0', 'max:1000000', 'decimal:0,3'],
            'prix_unitaire' => ['required', 'numeric', 'min:0', 'max:1000000000', 'decimal:0,2'],
        ];

        if (! $this->route('intrant')->mouvements()->exists()) {
            $regles['categorie'] = ['required', Rule::in(array_keys(Intrant::CATEGORIES))];
            $regles['unite'] = ['required', Rule::in(array_keys(Intrant::UNITES))];
        }

        return $regles;
    }
}
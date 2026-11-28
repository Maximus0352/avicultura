<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePeseeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('pesee'));
    }

    public function rules(): array
    {
        return [
            'date_pesee' => ['required', 'date', 'before_or_equal:today'],
            'nombre_sujets' => ['required', 'integer', 'min:1', 'max:1000000'],
            'poids_moyen' => ['required', 'numeric', 'gt:0', 'max:20', 'decimal:0,3'],
            'observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_pesee.before_or_equal' => 'La date ne peut pas être dans le futur.',
            'poids_moyen.max' => 'Le poids moyen ne peut pas dépasser 20 kg par sujet.',
        ];
    }
}
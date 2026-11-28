<?php

namespace App\Http\Requests;

use App\Models\Mortalite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMortaliteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('mortalite'));
    }

    public function rules(): array
    {
        return [
            'date_mortalite' => ['required', 'date', 'before_or_equal:today'],
            'quantite' => ['required', 'integer', 'min:1', 'max:1000000'],
            'motif' => ['required', Rule::in(array_keys(Mortalite::MOTIFS))],
            'observation' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_mortalite.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
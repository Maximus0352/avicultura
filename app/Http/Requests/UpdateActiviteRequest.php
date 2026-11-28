<?php

namespace App\Http\Requests;

use App\Models\Activite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActiviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('activite'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(Activite::TYPES))],
            'date_activite' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'date_activite.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ];
    }
}
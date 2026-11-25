<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $nameRequirement = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'name' => [$nameRequirement, 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'color' => ['sometimes', 'nullable', 'string'],
            'difficulty' => ['sometimes', 'string', 'in:easy,medium,hard'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get the validation messages for the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la matière est obligatoire.',
            'name.string' => 'Le nom de la matière doit être du texte.',
            'name.max' => 'Le nom de la matière ne peut pas dépasser 255 caractères.',
            'description.string' => 'La description doit être du texte.',
            'color.string' => 'La couleur doit être du texte.',
        ];
    }
}

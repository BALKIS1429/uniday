<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DailyTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'task_date' => [$required, 'date'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high'])],
            'is_completed' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Le titre de la tâche est obligatoire.',
            'title.string' => 'Le titre de la tâche doit être du texte.',
            'title.max' => 'Le titre de la tâche ne peut pas dépasser 255 caractères.',
            'task_date.required' => 'La date de la tâche est obligatoire.',
            'task_date.date' => 'La date de la tâche doit être une date valide.',
            'priority.in' => 'La priorité doit être low, medium ou high.',
            'is_completed.boolean' => 'Le statut terminé doit être un booléen.',
        ];
    }
}

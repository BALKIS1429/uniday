<?php

namespace App\Http\Requests\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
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
        $subjectIdRules = [
            'sometimes',
            'nullable',
            'integer',
            Rule::exists('subjects', 'id')->where('user_id', $this->user()->getAuthIdentifier()),
        ];

        if ($this->isMethod('GET')) {
            return [
                'subject_id' => $subjectIdRules,
                'status' => ['sometimes', Rule::enum(TaskStatus::class)],
                'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
                'due_date' => ['sometimes', 'date'],
                'search' => ['sometimes', 'nullable', 'string', 'max:255'],
                'due_date_order' => ['sometimes', Rule::in(['asc', 'desc'])],
            ];
        }

        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'subject_id' => $subjectIdRules,
            'due_date' => [$required, 'date'],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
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
            'title.required' => 'Le titre du devoir est obligatoire.',
            'title.string' => 'Le titre du devoir doit être du texte.',
            'title.max' => 'Le titre du devoir ne peut pas dépasser 255 caractères.',
            'description.string' => 'La description doit être du texte.',
            'subject_id.integer' => 'La matière sélectionnée est invalide.',
            'subject_id.exists' => 'La matière sélectionnée n’appartient pas à votre compte.',
            'due_date.required' => 'La date limite est obligatoire.',
            'due_date.date' => 'La date limite doit être une date valide.',
            'priority.enum' => 'La priorité doit être low, medium ou high.',
            'status.enum' => 'Le statut doit être pending, in_progress ou completed.',
        ];
    }
}

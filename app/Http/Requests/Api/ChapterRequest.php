<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChapterRequest extends FormRequest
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
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'subject_id' => [
                $required,
                'integer',
                Rule::exists('subjects', 'id')->where('user_id', $this->user()->getAuthIdentifier()),
            ],
            'title' => [$required, 'string', 'max:255'],
            'estimated_minutes' => [$required, 'integer', 'min:15', 'max:960'],
            'progress_percentage' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}

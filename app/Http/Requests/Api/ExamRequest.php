<?php

namespace App\Http\Requests\Api;

use App\Models\Exam;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ExamRequest extends FormRequest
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

        $examDateRules = [$required, 'date'];

        if ($this->isMethod('POST')) {
            $examDateRules[] = 'after_or_equal:today';
        }

        return [
            'subject_id' => [
                $required,
                'integer',
                Rule::exists('subjects', 'id')->where('user_id', $this->user()->getAuthIdentifier()),
            ],
            'exam_date' => $examDateRules,
            'exam_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'exam_type' => [$required, 'string', 'max:80'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['subject_id', 'exam_date', 'exam_type'])) {
                    return;
                }

                $existingExam = $this->route('exam') === null
                    ? null
                    : $this->user()->exams()->find($this->route('exam'));
                $subjectId = $this->input('subject_id', $existingExam?->subject_id);
                $examDate = $this->input('exam_date', $existingExam?->exam_date?->toDateString());
                $examType = $this->input('exam_type', $existingExam?->exam_type);

                if ($subjectId === null || $examDate === null || $examType === null) {
                    return;
                }

                if ($existingExam !== null && $this->filled('exam_date')) {
                    $requestedDate = Carbon::parse((string) $this->input('exam_date'));

                    if (
                        $requestedDate->lt(today())
                        && $requestedDate->toDateString() !== $existingExam->exam_date->toDateString()
                    ) {
                        $validator->errors()->add('exam_date', 'La nouvelle date de l’examen ne peut pas être dans le passé.');
                    }
                }

                $exam = Exam::query()
                    ->where('user_id', $this->user()->getAuthIdentifier())
                    ->where('subject_id', $subjectId)
                    ->whereDate('exam_date', $examDate)
                    ->where('exam_type', $examType);

                if ($this->route('exam') !== null) {
                    $exam->where('id', '!=', $this->route('exam'));
                }

                if ($exam->exists()) {
                    $validator->errors()->add('exam_date', 'Un examen de ce type existe déjà pour cette matière à cette date.');
                }
            },
        ];
    }
}

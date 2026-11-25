<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StudyAvailabilityRequest extends FormRequest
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
            'weekday' => [$required, 'integer', 'between:1,7'],
            'start_time' => [$required, 'date_format:H:i'],
            'end_time' => [$required, 'date_format:H:i'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['weekday', 'start_time', 'end_time'])) {
                    return;
                }

                $existingAvailability = $this->route('study_availability') === null
                    ? null
                    : $this->user()->studyAvailabilities()->find($this->route('study_availability'));
                $weekday = $this->input('weekday', $existingAvailability?->weekday);
                $startTime = $this->input('start_time', $existingAvailability?->start_time);
                $endTime = $this->input('end_time', $existingAvailability?->end_time);

                if ($weekday === null || $startTime === null || $endTime === null) {
                    return;
                }

                if ($startTime >= $endTime) {
                    $validator->errors()->add('end_time', 'L’heure de fin doit être postérieure à l’heure de début.');

                    return;
                }

                $availability = $this->user()->studyAvailabilities()
                    ->where('weekday', $weekday)
                    ->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);

                if ($this->route('study_availability') !== null) {
                    $availability->where('id', '!=', $this->route('study_availability'));
                }

                if ($availability->exists()) {
                    $validator->errors()->add('start_time', 'Cette plage horaire chevauche une disponibilité existante.');
                }
            },
        ];
    }
}

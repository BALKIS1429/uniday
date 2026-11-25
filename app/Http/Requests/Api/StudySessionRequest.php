<?php

namespace App\Http\Requests\Api;

use App\Models\Chapter;
use App\Models\Exam;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StudySessionRequest extends FormRequest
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
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('subjects', 'id')->where('user_id', $this->user()->getAuthIdentifier()),
            ],
            'chapter_id' => ['sometimes', 'nullable', 'integer', 'exists:chapters,id'],
            'exam_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('exams', 'id')->where('user_id', $this->user()->getAuthIdentifier()),
            ],
            'title' => [$required, 'string', 'max:255'],
            'session_date' => [$required, 'date'],
            'start_time' => [$required, 'date_format:H:i'],
            'duration_minutes' => [$required, 'integer', 'min:15', 'max:480'],
            'status' => ['sometimes', Rule::in(['planned', 'completed', 'cancelled'])],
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
                if ($validator->errors()->hasAny(['subject_id', 'chapter_id', 'exam_id'])) {
                    return;
                }

                $sessionId = $this->route('study_session');
                $session = $sessionId === null
                    ? null
                    : $this->user()->studySessions()->find($sessionId);
                $subjectId = $this->input('subject_id', $session?->subject_id);
                $chapterId = $this->input('chapter_id', $session?->chapter_id);
                $examId = $this->input('exam_id', $session?->exam_id);
                $sessionDate = $this->input('session_date', $session?->session_date?->toDateString());

                if ($chapterId !== null) {
                    $chapter = Chapter::query()->with('subject')->find($chapterId);

                    if ($chapter === null || $chapter->subject->user_id !== (int) $this->user()->getAuthIdentifier()) {
                        $validator->errors()->add('chapter_id', 'Le chapitre sélectionné ne vous appartient pas.');
                    } elseif ($subjectId === null || (int) $subjectId !== $chapter->subject_id) {
                        $validator->errors()->add('chapter_id', 'Le chapitre doit appartenir à la matière sélectionnée.');
                    }
                }

                $linkedExam = null;

                if ($examId !== null) {
                    $linkedExam = Exam::query()->find($examId);

                    if ($linkedExam === null || $linkedExam->user_id !== (int) $this->user()->getAuthIdentifier()) {
                        $validator->errors()->add('exam_id', 'L’examen sélectionné ne vous appartient pas.');
                    } elseif ($subjectId === null || (int) $subjectId !== $linkedExam->subject_id) {
                        $validator->errors()->add('exam_id', 'L’examen doit appartenir à la matière sélectionnée.');
                    }
                }

                if (
                    $linkedExam !== null
                    && $sessionDate !== null
                    && Carbon::parse($sessionDate)->greaterThanOrEqualTo($linkedExam->exam_date)
                ) {
                    $validator->errors()->add('session_date', 'Une séance de révision doit être programmée avant la date de l’examen.');
                }

                $status = $this->input('status', $session?->status ?? 'planned');

                if ($validator->errors()->isNotEmpty() || ! in_array($status, ['planned', 'completed'], true)) {
                    return;
                }

                $startTime = $this->input('start_time', $session?->start_time);
                $durationMinutes = $this->input('duration_minutes', $session?->duration_minutes);

                if ($sessionDate === null || $startTime === null || $durationMinutes === null) {
                    return;
                }

                $newStart = Carbon::parse($sessionDate.' '.$startTime);
                $newEnd = $newStart->copy()->addMinutes((int) $durationMinutes);
                $sessions = $this->user()->studySessions()
                    ->whereDate('session_date', $sessionDate)
                    ->whereIn('status', ['planned', 'completed'])
                    ->whereNull('postponed_at')
                    ->whereNull('superseded_at')
                    ->when($sessionId !== null, fn ($query) => $query->where('id', '!=', $sessionId))
                    ->get(['id', 'start_time', 'duration_minutes', 'session_date']);

                foreach ($sessions as $existingSession) {
                    $existingStart = Carbon::parse($existingSession->session_date->toDateString().' '.$existingSession->start_time);
                    $existingEnd = $existingStart->copy()->addMinutes($existingSession->duration_minutes);

                    if ($newStart->lt($existingEnd) && $newEnd->gt($existingStart)) {
                        $validator->errors()->add('start_time', 'Cette séance chevauche une autre séance déjà planifiée.');
                        break;
                    }
                }
            },
        ];
    }
}

<?php

namespace App\Http\Requests\Student;

use App\Http\Requests\Concerns\IndonesianMessages;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAnswerRequest extends FormRequest
{
    use IndonesianMessages;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Soal harus milik kuis pada pengerjaan ini, pilihan hanya A-D (FR-62).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var QuizAttempt $attempt */
        $attempt = $this->route('attempt');

        return [
            'quiz_question_id' => ['required', 'integer',
                Rule::exists('quiz_questions', 'id')->where('quiz_id', $attempt->quiz_id)],
            'choice' => ['required', Rule::in(QuizQuestion::CHOICES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'quiz_question_id' => 'Soal',
            'choice' => 'Pilihan jawaban',
        ];
    }
}

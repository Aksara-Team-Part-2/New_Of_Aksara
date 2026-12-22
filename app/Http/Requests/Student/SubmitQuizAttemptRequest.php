<?php

namespace App\Http\Requests\Student;

use App\Http\Requests\Concerns\IndonesianMessages;
use App\Models\QuizQuestion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitQuizAttemptRequest extends FormRequest
{
    use IndonesianMessages;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Jawaban terakhir dari form: answers[id soal] = A-D. Boleh kosong.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answers' => ['nullable', 'array'],
            'answers.*' => [Rule::in(QuizQuestion::CHOICES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['answers.*' => 'Pilihan jawaban'];
    }
}

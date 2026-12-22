<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\Concerns\IndonesianMessages;
use App\Models\QuizQuestion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuizQuestionRequest extends FormRequest
{
    use IndonesianMessages;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:1000'],
            'option_a' => ['required', 'string', 'max:150'],
            'option_b' => ['required', 'string', 'max:150'],
            'option_c' => ['required', 'string', 'max:150'],
            'option_d' => ['required', 'string', 'max:150'],
            'answer' => ['required', Rule::in(QuizQuestion::CHOICES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'question' => 'Pertanyaan',
            'option_a' => 'Pilihan A',
            'option_b' => 'Pilihan B',
            'option_c' => 'Pilihan C',
            'option_d' => 'Pilihan D',
            'answer' => 'Kunci jawaban',
        ];
    }
}

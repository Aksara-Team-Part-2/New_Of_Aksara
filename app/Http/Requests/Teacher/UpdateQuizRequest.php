<?php

namespace App\Http\Requests\Teacher;

use App\Models\Quiz;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateQuizRequest extends StoreQuizRequest
{
    /**
     * Sama dengan StoreQuizRequest, ditambah kunci durasi setelah ada pengerjaan (FR-29).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'duration_minutes' => ['required', 'integer', 'between:1,300', $this->durationIsLocked(...)],
        ]);
    }

    private function durationIsLocked(string $attribute, mixed $value, Closure $fail): void
    {
        /** @var Quiz $quiz */
        $quiz = $this->route('quiz');

        if ($quiz->hasAttempts() && (int) $value !== $quiz->duration_minutes) {
            $fail('Durasi tidak bisa diubah karena kuis sudah dikerjakan siswa.');
        }
    }
}

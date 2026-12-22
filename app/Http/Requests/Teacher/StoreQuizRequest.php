<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\Concerns\IndonesianMessages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuizRequest extends FormRequest
{
    use IndonesianMessages;

    /** Izin diperiksa di controller lewat Gate::authorize(). */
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
            'title' => ['required', 'string', 'max:150'],
            'duration_minutes' => ['required', 'integer', 'between:1,300'],
            'passing_score' => ['required', 'integer', 'between:0,100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul kuis',
            'duration_minutes' => 'Durasi',
            'passing_score' => 'Batas tuntas',
        ];
    }
}

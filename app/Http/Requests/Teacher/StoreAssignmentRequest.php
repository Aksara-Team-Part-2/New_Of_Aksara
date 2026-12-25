<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\Concerns\IndonesianMessages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentRequest extends FormRequest
{
    use IndonesianMessages {
        messages as indonesianMessages;
    }

    /** Izin diperiksa lewat middleware peran dan Gate::authorize() di controller. */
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
            'description' => ['nullable', 'string', 'max:2000'],
            'deadline' => ['required', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        // Pesan "after" bawaan trait ditujukan untuk jam jadwal.
        return [...$this->indonesianMessages(), 'deadline.after' => 'Deadline harus setelah waktu sekarang.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul tugas',
            'description' => 'Instruksi',
            'deadline' => 'Deadline',
        ];
    }
}

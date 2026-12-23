<?php

namespace App\Http\Requests\Student;

use App\Http\Requests\Concerns\IndonesianMessages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSubmissionRequest extends FormRequest
{
    use IndonesianMessages;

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
            'file' => ['required', 'file',
                'mimes:'.implode(',', config('aksara.uploads.submission.mimes')),
                'max:'.config('aksara.uploads.submission.max_kb')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => 'Berkas jawaban',
        ];
    }
}

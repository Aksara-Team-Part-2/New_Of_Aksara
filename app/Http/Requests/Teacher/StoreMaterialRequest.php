<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\Concerns\IndonesianMessages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file',
                'mimes:'.implode(',', config('aksara.uploads.material.mimes')),
                'max:'.config('aksara.uploads.material.max_kb')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul',
            'description' => 'Deskripsi',
            'file' => 'Berkas materi',
        ];
    }
}

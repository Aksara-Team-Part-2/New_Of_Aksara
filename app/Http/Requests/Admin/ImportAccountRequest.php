<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Berkas CSV akun.
 */
class ImportAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:1024']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas CSV dulu.',
            'file.extensions' => 'Berkas harus CSV. Di Excel: File, Save As, lalu pilih "CSV UTF-8".',
            'file.mimes' => 'Isi berkas bukan CSV. Di Excel: File, Save As, lalu pilih "CSV UTF-8".',
            'file.max' => 'Berkas CSV maksimal 1 MB.',
            'file.uploaded' => 'Berkas gagal diunggah. Coba lagi.',
        ];
    }
}

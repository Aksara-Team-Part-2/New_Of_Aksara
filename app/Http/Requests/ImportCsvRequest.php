<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Berkas CSV. Kesalahannya disimpan di bag bernama route-nya, supaya dua formulir di satu halaman tidak saling menampilkan.
 */
class ImportCsvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = (string) $this->route()?->getName();
    }

    /**
     * Jalankan impor; kesalahan isi berkas masuk ke bag yang sama dengan kesalahan berkasnya.
     *
     * @template TResult
     *
     * @param  Closure(UploadedFile): TResult  $import
     * @return TResult
     */
    public function import(Closure $import): mixed
    {
        /** @var UploadedFile $file */
        $file = $this->file('file');

        try {
            return $import($file);
        } catch (ValidationException $e) {
            throw $e->errorBag($this->errorBag);
        }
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

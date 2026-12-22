<?php

namespace App\Http\Requests\Concerns;

/**
 * Pesan validasi Bahasa Indonesia untuk aturan yang sering dipakai (KONVENSI bagian 8).
 * Nama kolom yang tampil diatur di method attributes() milik tiap Form Request.
 */
trait IndonesianMessages
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi untuk pilihan ini.',
            'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus berupa angka bulat.',
            'boolean' => ':attribute harus bernilai ya atau tidak.',
            'array' => ':attribute tidak valid.',
            'between.numeric' => ':attribute harus antara :min dan :max.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.file' => ':attribute maksimal :max KB.',
            'in' => ':attribute yang dipilih tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat :values.',
        ];
    }
}

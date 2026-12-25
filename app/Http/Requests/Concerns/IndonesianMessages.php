<?php

namespace App\Http\Requests\Concerns;

/**
 * Pesan validasi Bahasa Indonesia untuk aturan yang sering dipakai (KONVENSI bagian 8).
 * Nama kolom yang tampil diatur di method attributes() milik tiap Form Request.
 */
trait IndonesianMessages
{
    /**
     * @return array<string, string|array<string, string>>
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
            // Aturan ukuran harus berbentuk array per jenis isian, bukan kunci "max.string".
            'between' => ['numeric' => ':attribute harus antara :min dan :max.'],
            'max' => [
                'string' => ':attribute maksimal :max karakter.',
                'file' => ':attribute maksimal :max KB.',
            ],
            'in' => ':attribute yang dipilih tidak valid.',
            'exists' => ':attribute tidak ditemukan.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat :values.',
            'email.email' => ':attribute harus berupa alamat email yang benar.',
            'unique' => ':attribute sudah dipakai.',
            'date' => ':attribute harus berupa tanggal yang benar.',
            'date_format' => ':attribute harus berformat jam:menit.',
            'after' => ':attribute harus setelah jam mulai.',
            'file.file' => ':attribute harus berupa berkas.',
            'uploaded' => ':attribute gagal diunggah. Periksa ukuran berkas.',
            'url' => ':attribute harus berupa tautan http atau https.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'prohibited' => ':attribute tidak boleh diubah.',
            'min' => ['string' => ':attribute minimal :min karakter.'],
            'password.letters' => ':attribute harus mengandung huruf.',
            'password.numbers' => ':attribute harus mengandung angka.',
        ];
    }
}

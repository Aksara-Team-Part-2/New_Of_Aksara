<?php

namespace App\Models\Contracts;

/**
 * Model biar ga auto increment.
 */
interface CodedModel
{
    /** Awalan sebelum tahun: kode tabel (TT), kode role untuk users. */
    public function codePrefix(): string;

    /** Jumlah digit nomor urut: 6 untuk semua tabel, 4 untuk users. */
    public function codeDigits(): int;
}

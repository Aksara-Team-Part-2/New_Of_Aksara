<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Daftar siswa perlu perhatian dan rekap nilai (KONVENSI bagian 5). Pemilik: Nadhwa.
 *
 * KERANGKA SEMENTARA: nama dan tipe method sudah ditetapkan, isinya diisi pemilik modul.
 */
class MonitoringService
{
    /**
     * Siswa yang perlu perhatian guru (D-39).
     *
     * @return Collection<int, User>
     */
    public function studentsNeedingAttention(SchoolClass $schoolClass): Collection
    {
        return collect();
    }

    /**
     * Rekap nilai tugas dan kuis per siswa, dipakai halaman rekap dan ekspor Excel (FR-55).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function recap(SchoolClass $schoolClass): Collection
    {
        return collect();
    }
}

<?php

namespace App\Services;

use App\Models\PointLog;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * XP, badge, dan leaderboard (KONVENSI bagian 5). Pemilik: Luthfi.
 * KERANGKA SEMENTARA: nama dan tipe method sudah final, isinya belum.
 * sudah bisa memanggilnya sebelum logika gamifikasi selesai.
 */
class GamificationService
{
    /**
     * Catat XP untuk kiriman tugas. Mengembalikan null bila XP kiriman itu sudah pernah dicatat (FR-41).
     */
    public function awardForSubmission(Submission $submission): ?PointLog
    {
        return null;
    }

    /**
     * Catat XP untuk pengerjaan kuis yang dikirim tepat waktu. null bila sudah pernah dicatat (FR-41).
     */
    public function awardForQuizAttempt(QuizAttempt $attempt): ?PointLog
    {
        return null;
    }

    /**
     * Periksa dan berikan badge yang syaratnya sudah terpenuhi (D-14).
     */
    public function evaluateBadges(User $user): void
    {
        //
    }

    /**
     * Hitung ulang users.total_points dari point_logs.
     */
    public function recalculateTotal(User $user): void
    {
        //
    }

    /**
     * Hitung ulang total XP beberapa siswa sekaligus, setelah data yang punya XP dihapus.
     *
     * @param  iterable<int>  $userIds
     */
    public function recalculateTotals(iterable $userIds): void
    {
        //
    }

    /**
     * Daftar peringkat XP siswa di satu kelas (D-19).
     *
     * @return Collection<int, User>
     */
    public function leaderboard(SchoolClass $schoolClass, User $viewer): Collection
    {
        return collect();
    }
}

<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Badge;
use App\Models\PointLog;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * XP, badge, dan leaderboard (KONVENSI bagian 5). Pemilik: Luthfi.
 * Transaksi dibuka oleh controller yang memanggil, bukan di sini (NFR-05).
 */
class GamificationService
{
    /**
     * Catat XP kiriman tugas: tepat waktu +10 sampai +20 (makin awal makin besar), terlambat +3 (FR-40).
     * Satu kiriman hanya punya satu catatan XP (FR-41). Bila berkasnya diganti, catatan itu dihitung ulang
     * dari waktu kiriman terakhir, supaya berkas asal di hari pertama tidak mengunci bonus penuh.
     */
    public function awardForSubmission(Submission $submission): PointLog
    {
        $log = $submission->pointLog()->first();

        if ($log !== null) {
            $log->update(['points' => $this->pointsForAssignment($submission->assignment, $submission->submitted_at)]);
            $this->recalculateTotal($submission->student);
            $this->evaluateBadges($submission->student);

            return $log;
        }

        return $this->record($submission->student, $submission->assignment->class_id, [
            'submission_id' => $submission->id,
        ], $this->pointsForAssignment($submission->assignment, $submission->submitted_at));
    }

    /**
     * XP tugas bila dikumpulkan pada waktu $at (FR-40, D-03). Terlambat +3. Tepat waktu +10 ditambah bonus 0-10:
     * bonus penuh bila dikumpulkan saat tugas baru dibuat, 0 bila tepat di deadline,
     * sebanding dengan sisa waktu terhadap lama pengerjaan (dibuat sampai deadline).
     * Dipakai juga dashboard siswa untuk menampilkan XP bila dikumpulkan sekarang.
     */
    public function pointsForAssignment(Assignment $assignment, CarbonInterface $at): int
    {
        if ($at->greaterThan($assignment->deadline)) {
            return (int) config('aksara.xp.late');
        }

        $deadline = $assignment->deadline->getTimestamp();
        $window = $assignment->created_at === null ? 0 : $deadline - $assignment->created_at->getTimestamp();
        $remaining = $deadline - $at->getTimestamp();

        $bonus = 0;
        if ($window > 0) {
            $bonus = (int) round((int) config('aksara.xp.early_bonus_max') * min(max($remaining, 0), $window) / $window);
        }

        return (int) config('aksara.xp.on_time') + $bonus;
    }

    /**
     * Catat XP kuis +10, berapa pun skornya (FR-42). Hanya dipanggil bila siswa mengirim dalam batas waktu.
     * Mengembalikan null bila pengerjaan itu sudah pernah diberi XP (FR-41).
     */
    public function awardForQuizAttempt(QuizAttempt $attempt): ?PointLog
    {
        if ($attempt->pointLog()->exists()) {
            return null;
        }

        return $this->record($attempt->student, $attempt->quiz->class_id, [
            'quiz_attempt_id' => $attempt->id,
        ], (int) config('aksara.xp.quiz_completed'));
    }

    /**
     * Berikan semua badge yang belum dimiliki dan syaratnya sudah terpenuhi (FR-44, D-15).
     * Badge yang sudah dimiliki tidak diberikan lagi dan tidak dicabut (FR-45).
     */
    public function evaluateBadges(User $user): void
    {
        $user->attempts()
            ->whereNull('submitted_at')
            ->get()
            ->each(fn (QuizAttempt $attempt) => $attempt->finalizeIfExpired());

        $earned = Badge::query()
            ->whereNotIn('id', $user->badges()->pluck('badges.id'))
            ->get()
            ->filter(fn (Badge $badge) => $this->meetsRequirement($user, $badge));

        if ($earned->isNotEmpty()) {
            $user->badges()->attach($earned->modelKeys());
        }
    }

    /** total_points selalu dihitung ulang dari point_logs (D-34). */
    public function recalculateTotal(User $user): void
    {
        $user->forceFill(['total_points' => (int) $user->pointLogs()->sum('points')])->save();
    }

    /**
     * Hitung ulang total XP beberapa siswa sekaligus, setelah data yang punya XP dihapus (FR-43).
     *
     * @param  iterable<int>  $userIds
     */
    public function recalculateTotals(iterable $userIds): void
    {
        User::query()
            ->whereKey(collect($userIds)->all())
            ->get()
            ->each(fn (User $user) => $this->recalculateTotal($user));
    }

    /**
     * Peringkat XP siswa yang terdaftar di kelas: XP kelas tertinggi, lalu nama A-Z,
     * XP sama mendapat peringkat sama (FR-46, D-18, D-35).
     * Siswa melihat 10 besar ditambah barisnya sendiri; guru dan admin melihat semua (FR-47).
     *
     * @return Collection<int, array{rank: int, name: string, points: int, is_me: bool}>
     */
    public function leaderboard(SchoolClass $schoolClass, User $viewer): Collection
    {
        $students = $schoolClass->students()
            ->withSum(['pointLogs as class_points' => fn ($query) => $query->where('class_id', $schoolClass->id)], 'points')
            ->orderByDesc('class_points')
            ->orderBy('users.name')
            ->get();

        /** @var Collection<int, array{rank: int, name: string, points: int, is_me: bool}> $rows */
        $rows = collect();
        $rank = 0;
        $previousPoints = null;

        foreach ($students as $position => $student) {
            $points = (int) $student->getAttribute('class_points');

            if ($points !== $previousPoints) {
                $rank = $position + 1;
                $previousPoints = $points;
            }

            $rows->push([
                'rank' => $rank,
                'name' => $this->displayName($student, $viewer),
                'points' => $points,
                'is_me' => $student->is($viewer),
            ]);
        }

        if (! $viewer->isStudent()) {
            return $rows;
        }

        $topN = (int) config('aksara.leaderboard.top_n');

        return $rows->filter(fn (array $row, int $index) => $index < $topN || $row['is_me'])->values();
    }

    /**
     * Simpan catatan XP, hitung ulang total, lalu evaluasi badge.
     *
     * @param  array<string, int>  $source  submission_id atau quiz_attempt_id (D-33)
     */
    private function record(User $student, int $classId, array $source, int $points): PointLog
    {
        $log = PointLog::create([
            'user_id' => $student->id,
            'class_id' => $classId,
            'points' => $points,
            ...$source,
        ]);

        $this->recalculateTotal($student);
        $this->evaluateBadges($student);

        return $log;
    }

    private function meetsRequirement(User $user, Badge $badge): bool
    {
        return match ($badge->trigger_type) {
            Badge::TRIGGER_XP_THRESHOLD => $user->total_points >= (int) $badge->requirement_value,
            Badge::TRIGGER_ON_TIME_COUNT => $this->onTimeCount($user) >= (int) $badge->requirement_value,
            Badge::TRIGGER_QUIZ_PASSED => $this->finishedAttempts($user)->contains(fn (QuizAttempt $a) => $a->isPassed()),
            Badge::TRIGGER_PERFECT_QUIZ => $this->finishedAttempts($user)->contains(fn (QuizAttempt $a) => $a->isPerfect()),
            Badge::TRIGGER_QUIZ_IMPROVED => $this->hasImprovedQuiz($user),
            default => false,
        };
    }

    private function onTimeCount(User $user): int
    {
        return $user->submissions()
            ->with('assignment')
            ->get()
            ->reject(fn (Submission $submission) => $submission->isLate())
            ->count();
    }

    /**
     * @return Collection<int, QuizAttempt>
     */
    private function finishedAttempts(User $user): Collection
    {
        return $user->attempts()
            ->whereNotNull('submitted_at')
            ->with(['quiz', 'pointLog'])
            ->orderBy('submitted_at')
            ->get();
    }

    /**
     * quiz_improved (D-14): skor pengerjaan yang dikirim tepat waktu (punya catatan XP) lebih tinggi
     * dari rata-rata skor siswa itu pada kuis-kuis sebelumnya di kelas yang sama. Minimal 1 kuis sebelumnya.
     */
    private function hasImprovedQuiz(User $user): bool
    {
        $previousScores = [];

        foreach ($this->finishedAttempts($user) as $attempt) {
            $classId = $attempt->quiz->class_id;
            $previous = $previousScores[$classId] ?? [];

            if ($attempt->pointLog !== null && $previous !== []
                && $attempt->score > array_sum($previous) / count($previous)) {
                return true;
            }

            $previousScores[$classId][] = (int) $attempt->score;
        }

        return false;
    }

    /** Siswa lain melihat "Siswa (disembunyikan)"; guru, admin, dan dirinya sendiri melihat nama asli (FR-52). */
    private function displayName(User $student, User $viewer): string
    {
        if ($student->hide_from_leaderboard && $viewer->isStudent() && ! $student->is($viewer)) {
            return 'Siswa (disembunyikan)';
        }

        return $student->name;
    }
}

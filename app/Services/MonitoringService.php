<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Daftar siswa perlu perhatian dan rekap nilai (KONVENSI bagian 5). Pemilik: Nadhwa.
 */
class MonitoringService
{
    /**
     * Siswa dengan minimal sekian tugas terlambat atau tidak dikumpulkan, dari tugas yang
     * deadline-nya sudah lewat dalam rentang waktu di config (D-39). Tugas yang deadline-nya
     * lewat sebelum siswa masuk kelas tidak dihitung. Tiap siswa diberi atribut late_count
     * dan missing_count.
     *
     * @return Collection<int, User>
     */
    public function studentsNeedingAttention(SchoolClass $schoolClass): Collection
    {
        $from = now()->subDays((int) config('aksara.attention.window_days'));
        $assignments = $this->assignments($schoolClass)
            ->filter(fn (Assignment $a) => $a->isPastDeadline() && $a->deadline->greaterThanOrEqualTo($from));
        $minimum = (int) config('aksara.attention.min_problem_assignments');

        return $this->students($schoolClass)
            ->each(function (User $student) use ($assignments) {
                $counts = $this->activity($student, $assignments);
                $student->setAttribute('late_count', $counts['late']);
                $student->setAttribute('missing_count', $counts['missing']);
            })
            ->filter(fn (User $student) => $student->getAttribute('late_count') + $student->getAttribute('missing_count') >= $minimum)
            ->values()
            ->toBase();
    }

    /**
     * Rekap nilai dan keaktifan per siswa, dipakai halaman rekap dan ekspor Excel (FR-26, FR-55).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function recap(SchoolClass $schoolClass): Collection
    {
        $assignments = $this->assignments($schoolClass);
        $quizIds = $schoolClass->quizzes()->pluck('id');

        return $this->students($schoolClass)->toBase()
            ->map(fn (User $student) => $this->row($student, $assignments, $quizIds));
    }

    /**
     * Satu baris rekap untuk satu siswa.
     *
     * @param  Collection<int, Assignment>  $assignments
     * @param  Collection<int, mixed>  $quizIds
     * @return array<string, mixed>
     */
    private function row(User $student, Collection $assignments, Collection $quizIds): array
    {
        $grades = $this->submissionsOf($student, $assignments)->map(fn (Submission $s) => $s->grade);
        $scores = $student->attempts
            ->whereIn('quiz_id', $quizIds)
            ->whereNotNull('submitted_at')
            ->mapWithKeys(fn (QuizAttempt $a) => [$a->quiz_id => $a->score]);

        return [
            'student' => $student,
            'grades' => $grades->all(),
            'scores' => $scores->all(),
            'assignment_average' => $this->average($grades),
            'quiz_average' => $this->average($scores),
            ...$this->activity($student, $assignments),
        ];
    }

    /**
     * @return EloquentCollection<int, Assignment>
     */
    private function assignments(SchoolClass $schoolClass): EloquentCollection
    {
        return $schoolClass->assignments()->get();
    }

    /**
     * @return EloquentCollection<int, User>
     */
    private function students(SchoolClass $schoolClass): EloquentCollection
    {
        return $schoolClass->students()->with(['submissions', 'attempts'])->orderBy('users.name')->get();
    }

    /**
     * Kiriman siswa untuk daftar tugas ini, berkunci id tugas.
     *
     * @param  Collection<int, Assignment>  $assignments
     * @return Collection<int, Submission>
     */
    private function submissionsOf(User $student, Collection $assignments): Collection
    {
        $byId = $assignments->keyBy('id');

        return $student->submissions
            ->toBase()
            ->filter(fn (Submission $s) => $byId->has($s->assignment_id))
            ->each(fn (Submission $s) => $s->setRelation('assignment', $byId->get($s->assignment_id)))
            ->keyBy('assignment_id');
    }

    /**
     * @param  Collection<int, Assignment>  $assignments
     * @return array{on_time: int, late: int, missing: int}
     */
    private function activity(User $student, Collection $assignments): array
    {
        // Tugas yang sudah ditutup sebelum siswa masuk kelas bukan tanggungannya.
        $joinedAt = $student->getRelationValue('pivot')?->getAttribute('created_at');
        $assignments = $assignments->filter(fn (Assignment $a) => $joinedAt === null || ! $a->isPastDeadline($joinedAt));
        $submissions = $this->submissionsOf($student, $assignments);
        $late = $submissions->filter(fn (Submission $s) => $s->isLate())->count();

        return [
            'on_time' => $submissions->count() - $late,
            'late' => $late,
            'missing' => $assignments
                ->filter(fn (Assignment $a) => $a->isPastDeadline() && ! $submissions->has($a->id))
                ->count(),
        ];
    }

    /**
     * Rata-rata nilai yang sudah ada; null bila belum ada nilai.
     *
     * @param  Collection<array-key, mixed>  $values
     */
    private function average(Collection $values): ?float
    {
        $filled = $values->filter(fn (mixed $value) => $value !== null);

        return $filled->isEmpty() ? null : round((float) $filled->avg(), 1);
    }
}

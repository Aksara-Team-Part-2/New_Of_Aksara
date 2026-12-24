<?php

namespace App\Services;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Nilai tugas lewat CSV (FR-23, FR-24).
 *
 * assignment_id dan student_id sudah diisi template, jadi guru cukup mengisi grade dan feedback.
 * Pasangan keduanya menunjuk tepat satu kiriman (unik di tabel submissions).
 */
class GradeImporter
{
    /** assignment dan name hanya untuk dibaca guru; yang dipakai sistem adalah id-nya. */
    public const COLUMNS = ['assignment_id', 'assignment', 'student_id', 'name', 'grade', 'feedback'];

    public const REQUIRED = ['assignment_id', 'student_id', 'grade', 'feedback'];

    public const MAX_ROWS = 1000;

    /**
     * Kiriman di kelas yang diampu guru.
     *
     * @return Builder<Submission>
     */
    public function submissionsOf(User $teacher): Builder
    {
        return Submission::query()->whereHas('assignment.schoolClass', fn (Builder $query) => $query->where('teacher_id', $teacher->id));
    }

    /**
     * Baris template: satu tugas (termasuk yang sudah dinilai), atau semua kiriman yang belum dinilai.
     *
     * @return Collection<int, array{int, string, int, string, int|null, string|null}>
     */
    public function templateRows(User $teacher, ?int $assignmentId): Collection
    {
        return $this->submissionsOf($teacher)
            ->with(['assignment.schoolClass', 'student'])
            ->when($assignmentId === null, fn ($query) => $query->whereNull('grade'), fn ($query) => $query->where('assignment_id', $assignmentId))
            ->get()
            ->sortBy(fn (Submission $submission) => [$submission->assignment_id, $submission->student->name])
            ->map(fn (Submission $submission) => [
                $submission->assignment_id,
                "{$submission->assignment->title} ({$submission->assignment->schoolClass->name})",
                $submission->student_id,
                $submission->student->name,
                $submission->grade,
                $submission->feedback,
            ])
            ->values()
            ->toBase();
    }

    /**
     * Baris dengan grade kosong dilewati. Bila ada satu baris yang salah, tidak ada yang disimpan.
     *
     * @param  Collection<int, array<string, string>>  $rows  berkunci nomor baris
     * @return array{saved: int, skipped: int}
     */
    public function import(User $teacher, Collection $rows): array
    {
        $filled = $rows->filter(fn (array $row) => $row['grade'] !== '');
        $key = fn (array $row): string => $row['assignment_id'].'-'.$row['student_id'];

        $submissions = $this->submissionsOf($teacher)
            ->whereIn('assignment_id', $filled->pluck('assignment_id'))
            ->get()
            ->keyBy(fn (Submission $submission) => "{$submission->assignment_id}-{$submission->student_id}");
        $errors = [];

        foreach ($filled as $line => $row) {
            if (! $submissions->has($key($row))) {
                $errors[] = "Baris {$line}: kiriman tidak ditemukan. Jangan ubah kolom assignment_id dan student_id dari template.";
            }
            if (! ctype_digit($row['grade']) || (int) $row['grade'] > 100) {
                $errors[] = "Baris {$line}: grade harus angka bulat 0 sampai 100.";
            }
            if (mb_strlen($row['feedback']) > 1000) {
                $errors[] = "Baris {$line}: feedback maksimal 1000 karakter.";
            }
        }

        foreach ($filled->groupBy($key, preserveKeys: true)->filter(fn (Collection $same) => $same->count() > 1) as $same) {
            $errors[] = 'Baris '.$same->keys()->join(', ', ' dan ').': siswa dan tugasnya sama.';
        }

        if ($filled->isEmpty()) {
            $errors[] = 'Belum ada nilai yang diisi. Isi kolom grade dulu.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        DB::transaction(fn () => $filled->each(fn (array $row) => $submissions[$key($row)]->update([
            'grade' => (int) $row['grade'],
            'feedback' => $row['feedback'] === '' ? null : $row['feedback'],
        ])));

        return ['saved' => $filled->count(), 'skipped' => $rows->count() - $filled->count()];
    }
}

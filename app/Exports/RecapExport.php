<?php

namespace App\Exports;

use App\Models\Assignment;
use App\Models\Quiz;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;

/**
 * Rekap nilai dan keaktifan kelas dalam bentuk Excel (FR-55).
 */
class RecapExport implements FromArray
{
    /**
     * @param  Collection<int, Assignment>  $assignments
     * @param  Collection<int, Quiz>  $quizzes
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(
        private Collection $assignments,
        private Collection $quizzes,
        private Collection $rows,
    ) {}

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $heading = [
            'Nama',
            ...$this->assignments->map(fn (Assignment $a) => $this->safe('Tugas: '.$a->title))->all(),
            ...$this->quizzes->map(fn (Quiz $q) => $this->safe('Kuis: '.$q->title))->all(),
            'Rata-rata tugas', 'Rata-rata kuis', 'Tepat waktu', 'Terlambat', 'Tidak mengumpulkan',
        ];

        return [$heading, ...$this->rows->map(fn (array $row) => $this->line($row))->all()];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, mixed>
     */
    private function line(array $row): array
    {
        return [
            $this->safe($row['student']->name),
            ...$this->assignments->map(fn (Assignment $a) => $row['grades'][$a->id] ?? '-')->all(),
            ...$this->quizzes->map(fn (Quiz $q) => $row['scores'][$q->id] ?? '-')->all(),
            $row['assignment_average'] ?? '-',
            $row['quiz_average'] ?? '-',
            (string) $row['on_time'],
            (string) $row['late'],
            (string) $row['missing'],
        ];
    }

    /** Teks yang diawali =, +, -, atau @ bisa dibaca Excel sebagai rumus, jadi diberi tanda petik. */
    private function safe(string $text): string
    {
        return preg_match('/^[=+\-@]/', $text) === 1 ? "'".$text : $text;
    }
}

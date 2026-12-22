<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

/**
 * Satu kuis contoh berisi tiga soal di kelas demo, untuk mencoba alur kuis.
 */
class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $kelas = SchoolClass::query()->where('name', 'X IPA 1 - Fisika')->firstOrFail();

        $quiz = $kelas->quizzes()->create([
            'title' => 'Kuis Gerak Lurus',
            'duration_minutes' => 10,
            'passing_score' => config('aksara.quiz.default_passing_score'),
        ]);

        $questions = [
            ['Satuan kecepatan dalam SI adalah ...', 'km/jam', 'm/s', 'm/s²', 'N', 'B'],
            ['Benda yang bergerak lurus beraturan memiliki ...', 'Kecepatan tetap', 'Percepatan tetap', 'Kecepatan nol', 'Gaya bertambah', 'A'],
            ['Mobil menempuh 100 m dalam 20 s. Kecepatan rata-ratanya ...', '2 m/s', '20 m/s', '5 m/s', '120 m/s', 'C'],
        ];

        foreach ($questions as [$question, $a, $b, $c, $d, $answer]) {
            $quiz->questions()->create([
                'question' => $question,
                'option_a' => $a,
                'option_b' => $b,
                'option_c' => $c,
                'option_d' => $d,
                'answer' => $answer,
            ]);
        }
    }
}

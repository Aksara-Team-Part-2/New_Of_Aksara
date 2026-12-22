<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

/**
 * Lima badge contoh, satu untuk setiap jenis pemicu (D-14).
 * Berkas ikonnya belum ada, jadi tampilan memakai ikon piala sampai admin mengunggah ikon.
 */
class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            ['Pemula Aktif', 'Mengumpulkan 50 XP pertama.', Badge::TRIGGER_XP_THRESHOLD, 50],
            ['Selalu Tepat Waktu', 'Mengumpulkan 3 tugas tepat waktu.', Badge::TRIGGER_ON_TIME_COUNT, 3],
            ['Lulus Kuis', 'Mencapai batas tuntas pada sebuah kuis.', Badge::TRIGGER_QUIZ_PASSED, null],
            ['Nilai Sempurna', 'Menjawab semua soal kuis dengan benar.', Badge::TRIGGER_PERFECT_QUIZ, null],
            ['Terus Meningkat', 'Skor kuis lebih tinggi dari rata-rata kuis sebelumnya.', Badge::TRIGGER_QUIZ_IMPROVED, null],
        ];

        foreach ($badges as [$name, $description, $trigger, $value]) {
            Badge::create([
                'name' => $name,
                'description' => $description,
                'icon_path' => 'badges/'.$trigger.'.png',
                'trigger_type' => $trigger,
                'requirement_value' => $value,
            ]);
        }
    }
}

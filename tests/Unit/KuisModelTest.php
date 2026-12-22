<?php

namespace Tests\Unit;

use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Aturan bisnis kuis di model Quiz dan QuizAttempt (KONVENSI bagian 2).
 */
class KuisModelTest extends TestCase
{
    use RefreshDatabase;

    /** Kuis 10 menit dengan sejumlah soal yang kuncinya semua A. */
    private function kuis(int $jumlahSoal): Quiz
    {
        $quiz = Quiz::factory()->create(['duration_minutes' => 10, 'passing_score' => 70]);
        QuizQuestion::factory()->count($jumlahSoal)->for($quiz)->create(['answer' => 'A']);

        return $quiz;
    }

    /** FR-35: skor = pembulatan(benar / jumlah seluruh soal x 100), soal tanpa jawaban dihitung salah */
    public function test_skor_dibulatkan_dari_jumlah_seluruh_soal(): void
    {
        $quiz = $this->kuis(3);
        $ids = $quiz->questions()->pluck('id')->all();

        $this->assertSame(67, $quiz->calculateScore([$ids[0] => 'A', $ids[1] => 'A', $ids[2] => 'B']));
        $this->assertSame(33, $quiz->calculateScore([$ids[0] => 'A']));
        $this->assertSame(0, $quiz->calculateScore([]));
        $this->assertSame(0, $this->kuis(0)->calculateScore([]));
    }

    /** FR-34: batas akhir = waktu mulai + durasi + toleransi 30 detik */
    public function test_batas_waktu_termasuk_toleransi_30_detik(): void
    {
        $attempt = QuizAttempt::factory()->for($this->kuis(1))->create([
            'started_at' => Carbon::parse('2026-12-01 08:00:00'),
        ]);

        $this->assertEquals(Carbon::parse('2026-12-01 08:10:00'), $attempt->endsAt());
        $this->assertEquals(Carbon::parse('2026-12-01 08:10:30'), $attempt->deadline());
        $this->assertTrue($attempt->isWithinTime(Carbon::parse('2026-12-01 08:10:30')));
        $this->assertFalse($attempt->isWithinTime(Carbon::parse('2026-12-01 08:10:31')));
    }

    /** FR-63: waktu habis tanpa dikirim, skor dihitung dari jawaban tersimpan */
    public function test_pengerjaan_kedaluwarsa_diselesaikan_dari_jawaban_tersimpan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00'));
        $quiz = $this->kuis(2);
        $attempt = QuizAttempt::factory()->for($quiz)->create(['started_at' => now()]);
        QuizAnswer::factory()->for($attempt)->create([
            'quiz_question_id' => $quiz->questions()->value('id'),
            'choice' => 'A',
        ]);

        $this->assertFalse($attempt->finalizeIfExpired());

        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));

        $this->assertTrue($attempt->finalizeIfExpired());
        $this->assertSame(50, $attempt->score);
        $this->assertEquals(Carbon::parse('2026-12-01 08:10:30'), $attempt->submitted_at);
        $this->assertFalse($attempt->finalizeIfExpired());
        $this->assertDatabaseCount('point_logs', 0);
    }

    /** FR-63: Quiz::finalizeExpiredAttempts() menyelesaikan semua pengerjaan yang waktunya habis */
    public function test_semua_pengerjaan_kedaluwarsa_di_kuis_diselesaikan(): void
    {
        $quiz = $this->kuis(1);
        $lama = QuizAttempt::factory()->for($quiz)->create(['started_at' => now()->subHour()]);
        $baru = QuizAttempt::factory()->for($quiz)->create(['started_at' => now()]);

        $quiz->finalizeExpiredAttempts();

        $this->assertTrue($lama->fresh()?->isFinished());
        $this->assertSame(0, $lama->fresh()?->score);
        $this->assertFalse($baru->fresh()?->isFinished());
    }

    /** D-01, D-02: lulus bila skor >= batas tuntas; sempurna bila skor 100 */
    public function test_lulus_dan_sempurna(): void
    {
        $quiz = $this->kuis(1);

        $this->assertTrue(QuizAttempt::factory()->for($quiz)->make(['score' => 70])->isPassed());
        $this->assertFalse(QuizAttempt::factory()->for($quiz)->make(['score' => 69])->isPassed());
        $this->assertFalse(QuizAttempt::factory()->for($quiz)->make(['score' => null])->isPassed());
        $this->assertTrue(QuizAttempt::factory()->for($quiz)->make(['score' => 100])->isPerfect());
        $this->assertFalse(QuizAttempt::factory()->for($quiz)->make(['score' => 99])->isPerfect());
    }

    /** D-12: kuis dianggap terkunci setelah ada pengerjaan */
    public function test_kuis_terkunci_setelah_ada_pengerjaan(): void
    {
        $quiz = $this->kuis(1);
        $this->assertFalse($quiz->hasAttempts());

        QuizAttempt::factory()->for($quiz)->create();
        $this->assertTrue($quiz->hasAttempts());
    }
}

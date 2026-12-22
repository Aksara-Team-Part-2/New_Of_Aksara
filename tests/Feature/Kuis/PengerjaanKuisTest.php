<?php

namespace Tests\Feature\Kuis;

use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Siswa mengerjakan kuis: mulai, simpan jawaban, kirim, dan waktu habis (FR-30 s.d. FR-35, FR-62, FR-63).
 */
class PengerjaanKuisTest extends TestCase
{
    use RefreshDatabase;

    private User $siswa;

    private SchoolClass $kelas;

    private Quiz $quiz;

    private QuizQuestion $soal1;

    private QuizQuestion $soal2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-01 08:00:00'));

        $this->siswa = User::factory()->student()->create();
        $this->kelas = SchoolClass::factory()->create();
        $this->kelas->students()->attach($this->siswa);

        $this->quiz = Quiz::factory()->for($this->kelas)->create(['duration_minutes' => 10, 'passing_score' => 70]);
        $this->soal1 = QuizQuestion::factory()->for($this->quiz)->create(['answer' => 'A']);
        $this->soal2 = QuizQuestion::factory()->for($this->quiz)->create(['answer' => 'B']);
    }

    private function pengerjaan(): QuizAttempt
    {
        return QuizAttempt::factory()->for($this->quiz)->for($this->siswa, 'student')->create(['started_at' => now()]);
    }

    /** Siswa melihat daftar kuis di kelas yang diikutinya; siswa lain ditolak (NFR-03) */
    public function test_siswa_melihat_daftar_kuis_kelasnya(): void
    {
        $this->actingAs($this->siswa)
            ->get(route('student.classes.quizzes.index', $this->kelas))
            ->assertOk()
            ->assertSee($this->quiz->title);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('student.classes.quizzes.index', $this->kelas))
            ->assertForbidden();
    }

    /** FR-30: siswa memulai kuis dan waktu mulai dicatat */
    public function test_siswa_dapat_memulai_kuis(): void
    {
        $this->actingAs($this->siswa);

        $response = $this->post(route('student.quizzes.attempts.start', $this->quiz));

        $attempt = QuizAttempt::query()->firstOrFail();
        $response->assertRedirect(route('student.attempts.show', $attempt));
        $this->assertEquals(now(), $attempt->started_at);
        $this->assertSame($this->siswa->id, $attempt->student_id);

        $this->get(route('student.attempts.show', $attempt))
            ->assertOk()
            ->assertSee($this->soal1->question)
            ->assertSee('Sisa waktu');
    }

    /** FR-31: kuis tanpa soal tidak bisa dimulai */
    public function test_kuis_tanpa_soal_tidak_dapat_dimulai(): void
    {
        $kosong = Quiz::factory()->for($this->kelas)->create();

        $this->actingAs($this->siswa)
            ->post(route('student.quizzes.attempts.start', $kosong))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    /** FR-32: pengerjaan kedua pada kuis yang sama ditolak */
    public function test_pengerjaan_kedua_ditolak(): void
    {
        $attempt = $this->pengerjaan();
        $attempt->finish(now());

        $this->actingAs($this->siswa)
            ->post(route('student.quizzes.attempts.start', $this->quiz))
            ->assertRedirect(route('student.attempts.show', $attempt))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('quiz_attempts', 1);
    }

    /** FR-30: menekan Mulai lagi saat pengerjaan belum selesai hanya melanjutkan pengerjaan yang sama */
    public function test_mulai_lagi_melanjutkan_pengerjaan_yang_sama(): void
    {
        $attempt = $this->pengerjaan();

        $this->actingAs($this->siswa)
            ->post(route('student.quizzes.attempts.start', $this->quiz))
            ->assertRedirect(route('student.attempts.show', $attempt))
            ->assertSessionMissing('error');

        $this->assertDatabaseCount('quiz_attempts', 1);
    }

    /** NFR-03: siswa yang tidak terdaftar di kelas tidak bisa memulai kuis */
    public function test_siswa_bukan_anggota_kelas_tidak_dapat_memulai(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->post(route('student.quizzes.attempts.start', $this->quiz))
            ->assertForbidden();

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    /** FR-62: jawaban disimpan setiap dipilih dan tampil lagi saat kuis dibuka ulang */
    public function test_jawaban_tersimpan_dan_tampil_lagi(): void
    {
        $attempt = $this->pengerjaan();
        $this->actingAs($this->siswa);

        $this->patchJson(route('student.attempts.answers.save', $attempt), [
            'quiz_question_id' => $this->soal1->id, 'choice' => 'C',
        ])->assertOk()->assertJson(['saved' => true]);

        $this->patchJson(route('student.attempts.answers.save', $attempt), [
            'quiz_question_id' => $this->soal1->id, 'choice' => 'A',
        ])->assertOk();

        $this->assertDatabaseCount('quiz_answers', 1);
        $this->get(route('student.attempts.show', $attempt))
            ->assertOk()
            ->assertViewHas('savedAnswers', fn ($answers) => $answers->get($this->soal1->id) === 'A');
    }

    /** FR-62: jawaban untuk soal dari kuis lain atau pilihan di luar A-D ditolak */
    public function test_jawaban_tidak_valid_ditolak(): void
    {
        $attempt = $this->pengerjaan();
        $soalLain = QuizQuestion::factory()->create();
        $this->actingAs($this->siswa);

        $this->patchJson(route('student.attempts.answers.save', $attempt), [
            'quiz_question_id' => $soalLain->id, 'choice' => 'A',
        ])->assertJsonValidationErrors('quiz_question_id');

        $this->patchJson(route('student.attempts.answers.save', $attempt), [
            'quiz_question_id' => $this->soal1->id, 'choice' => 'E',
        ])->assertJsonValidationErrors('choice');

        $this->assertDatabaseCount('quiz_answers', 0);
    }

    /** FR-34: jawaban masih diterima tepat di batas waktu + 30 detik, dan ditolak sesudahnya */
    public function test_jawaban_setelah_batas_waktu_ditolak(): void
    {
        $attempt = $this->pengerjaan();
        $this->actingAs($this->siswa);

        $this->travelTo(Carbon::parse('2026-12-01 08:10:30'));
        $this->patchJson(route('student.attempts.answers.save', $attempt), [
            'quiz_question_id' => $this->soal1->id, 'choice' => 'A',
        ])->assertOk();

        $this->travelTo(Carbon::parse('2026-12-01 08:10:31'));
        $this->patchJson(route('student.attempts.answers.save', $attempt), [
            'quiz_question_id' => $this->soal2->id, 'choice' => 'B',
        ])->assertForbidden();

        $this->assertDatabaseCount('quiz_answers', 1);
    }

    /** FR-35, FR-42: kirim dalam batas waktu menghitung skor dan memberi XP +10 */
    public function test_kirim_dalam_batas_waktu_menghitung_skor_dan_memberi_xp(): void
    {
        $attempt = $this->pengerjaan();
        $this->actingAs($this->siswa);

        $this->post(route('student.attempts.submit', $attempt), [
            'answers' => [$this->soal1->id => 'A', $this->soal2->id => 'C'],
        ])->assertRedirect(route('student.attempts.show', $attempt));

        $attempt->refresh();
        $this->assertSame(50, $attempt->score);
        $this->assertTrue($attempt->isFinished());
        $this->assertDatabaseHas('point_logs', ['quiz_attempt_id' => $attempt->id, 'points' => 10]);
        $this->assertSame(10, $this->siswa->fresh()?->total_points);

        $this->get(route('student.attempts.show', $attempt))->assertOk()->assertSee('Belum tuntas');
    }

    /** FR-34, FR-63: kiriman setelah batas waktu diselesaikan dari jawaban tersimpan, tanpa XP */
    public function test_kirim_setelah_batas_waktu_tanpa_xp(): void
    {
        $attempt = $this->pengerjaan();
        QuizAnswer::factory()->for($attempt)->for($this->soal1)->create(['choice' => 'A']);
        $this->actingAs($this->siswa);

        $this->travelTo(Carbon::parse('2026-12-01 08:15:00'));
        $this->post(route('student.attempts.submit', $attempt), [
            'answers' => [$this->soal1->id => 'A', $this->soal2->id => 'B'],
        ])->assertSessionHas('error');

        $this->assertSame(50, $attempt->fresh()?->score);
        $this->assertDatabaseCount('point_logs', 0);
    }

    /** FR-63: membuka kuis setelah waktu habis langsung menyelesaikan pengerjaan dan menampilkan hasil */
    public function test_membuka_kuis_setelah_waktu_habis_menampilkan_hasil(): void
    {
        $attempt = $this->pengerjaan();
        $this->actingAs($this->siswa);

        $this->travelTo(Carbon::parse('2026-12-01 09:00:00'));

        $this->get(route('student.attempts.show', $attempt))
            ->assertOk()
            ->assertViewIs('student.attempts.result');

        $this->assertSame(0, $attempt->fresh()?->score);
        $this->assertDatabaseCount('point_logs', 0);
    }

    /** FR-32, D-36: jawaban dan kiriman untuk pengerjaan yang sudah selesai ditolak */
    public function test_pengerjaan_selesai_tidak_bisa_diubah(): void
    {
        $attempt = $this->pengerjaan();
        $attempt->finish(now());
        $this->actingAs($this->siswa);

        $this->patchJson(route('student.attempts.answers.save', $attempt), [
            'quiz_question_id' => $this->soal1->id, 'choice' => 'A',
        ])->assertForbidden();

        $this->post(route('student.attempts.submit', $attempt), [
            'answers' => [$this->soal1->id => 'A', $this->soal2->id => 'B'],
        ])->assertRedirect(route('student.attempts.show', $attempt));

        $this->assertSame(0, $attempt->fresh()?->score);
        $this->assertDatabaseCount('point_logs', 0);
    }

    /** Jawaban di form untuk soal yang bukan milik kuis ini diabaikan */
    public function test_jawaban_form_untuk_soal_kuis_lain_diabaikan(): void
    {
        $attempt = $this->pengerjaan();
        $soalLain = QuizQuestion::factory()->create();

        $this->actingAs($this->siswa)->post(route('student.attempts.submit', $attempt), [
            'answers' => [$soalLain->id => 'A', $this->soal1->id => 'A'],
        ]);

        $this->assertDatabaseMissing('quiz_answers', ['quiz_question_id' => $soalLain->id]);
        $this->assertDatabaseHas('quiz_answers', ['quiz_question_id' => $this->soal1->id, 'choice' => 'A']);
    }

    /** NFR-03: siswa lain tidak bisa membuka atau mengirim pengerjaan milik orang lain */
    public function test_siswa_lain_tidak_dapat_membuka_pengerjaan(): void
    {
        $attempt = $this->pengerjaan();
        $this->actingAs(User::factory()->student()->create());

        $this->get(route('student.attempts.show', $attempt))->assertForbidden();
        $this->post(route('student.attempts.submit', $attempt))->assertForbidden();
    }
}

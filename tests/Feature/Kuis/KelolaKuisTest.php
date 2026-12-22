<?php

namespace Tests\Feature\Kuis;

use App\Models\PointLog;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guru mengelola kuis dan melihat hasilnya (FR-27, FR-29, FR-36, FR-43).
 */
class KelolaKuisTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private SchoolClass $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::factory()->teacher()->create();
        $this->kelas = SchoolClass::factory()->for($this->guru, 'teacher')->create();
    }

    /** FR-27: guru pengampu membuat kuis dengan judul, durasi, dan batas tuntas */
    public function test_guru_pengampu_dapat_membuat_kuis(): void
    {
        $this->actingAs($this->guru);

        $this->get(route('teacher.classes.quizzes.index', $this->kelas))->assertOk();
        $this->get(route('teacher.classes.quizzes.create', $this->kelas))->assertOk()->assertSee('value="70"', false);

        $response = $this->post(route('teacher.classes.quizzes.store', $this->kelas), [
            'title' => 'Kuis Bab 1',
            'duration_minutes' => 20,
            'passing_score' => 75,
        ]);

        $quiz = Quiz::query()->firstOrFail();
        $response->assertRedirect(route('teacher.quizzes.show', $quiz));
        $this->assertSame($this->kelas->id, $quiz->class_id);
        $this->assertSame(75, $quiz->passing_score);

        $this->get(route('teacher.quizzes.show', $quiz))->assertOk()->assertSee('Kuis Bab 1');
    }

    /** FR-27: durasi di luar 1-300 menit, batas tuntas di luar 0-100, atau judul kosong ditolak */
    public function test_isian_kuis_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post(route('teacher.classes.quizzes.store', $this->kelas), [
                'title' => '',
                'duration_minutes' => 0,
                'passing_score' => 101,
            ])
            ->assertSessionHasErrors(['title', 'duration_minutes', 'passing_score']);

        $this->assertDatabaseCount('quizzes', 0);
    }

    /** NFR-03: guru lain tidak bisa mengelola kuis di kelas yang tidak diampunya */
    public function test_guru_lain_tidak_dapat_mengelola_kuis(): void
    {
        $quiz = Quiz::factory()->for($this->kelas)->create();
        $this->actingAs(User::factory()->teacher()->create());

        $this->get(route('teacher.classes.quizzes.index', $this->kelas))->assertForbidden();
        $this->post(route('teacher.classes.quizzes.store', $this->kelas), [
            'title' => 'Kuis', 'duration_minutes' => 10, 'passing_score' => 70,
        ])->assertForbidden();
        $this->get(route('teacher.quizzes.show', $quiz))->assertForbidden();
        $this->delete(route('teacher.quizzes.destroy', $quiz))->assertForbidden();

        $this->assertModelExists($quiz);
    }

    /** FR-03: siswa tidak bisa membuka halaman kuis milik guru */
    public function test_siswa_tidak_dapat_membuka_halaman_guru(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->get(route('teacher.classes.quizzes.index', $this->kelas))
            ->assertForbidden();
    }

    /** FR-27: guru mengubah kuis */
    public function test_guru_dapat_mengubah_kuis(): void
    {
        $quiz = Quiz::factory()->for($this->kelas)->create(['duration_minutes' => 10]);
        $this->actingAs($this->guru);

        $this->get(route('teacher.quizzes.edit', $quiz))->assertOk();

        $this->put(route('teacher.quizzes.update', $quiz), [
            'title' => 'Judul Baru',
            'duration_minutes' => 15,
            'passing_score' => 80,
        ])->assertRedirect(route('teacher.quizzes.show', $quiz));

        $this->assertSame('Judul Baru', $quiz->fresh()?->title);
        $this->assertSame(15, $quiz->fresh()?->duration_minutes);
    }

    /** FR-29: durasi tidak bisa diubah setelah ada pengerjaan, judul masih boleh */
    public function test_durasi_dikunci_setelah_ada_pengerjaan(): void
    {
        $quiz = Quiz::factory()->for($this->kelas)->create(['duration_minutes' => 10]);
        QuizAttempt::factory()->for($quiz)->create();
        $this->actingAs($this->guru);

        $this->get(route('teacher.quizzes.show', $quiz))->assertOk()->assertSee('tidak bisa diubah lagi');

        $this->put(route('teacher.quizzes.update', $quiz), [
            'title' => 'Judul Baru', 'duration_minutes' => 30, 'passing_score' => 70,
        ])->assertSessionHasErrors('duration_minutes');

        $this->put(route('teacher.quizzes.update', $quiz), [
            'title' => 'Judul Baru', 'duration_minutes' => 10, 'passing_score' => 70,
        ])->assertSessionHasNoErrors();

        $this->assertSame(10, $quiz->fresh()?->duration_minutes);
        $this->assertSame('Judul Baru', $quiz->fresh()?->title);
    }

    /** FR-43: menghapus kuis ikut menghapus XP-nya, lalu total XP siswa dihitung ulang */
    public function test_hapus_kuis_menghapus_xp_dan_menghitung_ulang_total(): void
    {
        $siswa = User::factory()->student()->create();
        $quiz = Quiz::factory()->for($this->kelas)->create();
        $attempt = QuizAttempt::factory()->for($quiz)->for($siswa, 'student')->submitted()->create();

        PointLog::factory()->for($siswa, 'user')->for($this->kelas, 'schoolClass')
            ->for($attempt, 'quizAttempt')->forQuizAttempt()->create(['points' => 10]);
        PointLog::factory()->for($siswa, 'user')->for($this->kelas, 'schoolClass')->create(['points' => 3]);
        app(GamificationService::class)->recalculateTotal($siswa);
        $this->assertSame(13, $siswa->fresh()?->total_points);

        $this->actingAs($this->guru)
            ->delete(route('teacher.quizzes.destroy', $quiz))
            ->assertRedirect(route('teacher.classes.quizzes.index', $this->kelas));

        $this->assertModelMissing($quiz);
        $this->assertDatabaseMissing('point_logs', ['quiz_attempt_id' => $attempt->id]);
        $this->assertSame(3, $siswa->fresh()?->total_points);
    }

    /** FR-36, FR-63: guru melihat hasil kuis; pengerjaan yang waktunya habis diselesaikan dulu */
    public function test_guru_melihat_hasil_kuis(): void
    {
        $quiz = Quiz::factory()->for($this->kelas)->create(['duration_minutes' => 10]);
        $soal = QuizQuestion::factory()->for($quiz)->create(['answer' => 'A']);

        $selesai = User::factory()->student()->create(['name' => 'Ani Selesai']);
        $habis = User::factory()->student()->create(['name' => 'Budi Habis']);
        $belum = User::factory()->student()->create(['name' => 'Cici Belum']);
        $this->kelas->students()->attach([$selesai->id, $habis->id, $belum->id]);

        QuizAttempt::factory()->for($quiz)->for($selesai, 'student')->create(['score' => 100, 'submitted_at' => now()]);
        $kedaluwarsa = QuizAttempt::factory()->for($quiz)->for($habis, 'student')->create(['started_at' => now()->subHour()]);
        QuizAnswer::factory()->for($kedaluwarsa)->for($soal)->create(['choice' => 'A']);

        $this->actingAs($this->guru)
            ->get(route('teacher.quizzes.results', $quiz))
            ->assertOk()
            ->assertSeeInOrder(['Ani Selesai', 'Tuntas', 'Budi Habis', 'Tuntas', 'Cici Belum', 'Belum mengerjakan']);

        $this->assertSame(100, $kedaluwarsa->fresh()?->score);
    }
}

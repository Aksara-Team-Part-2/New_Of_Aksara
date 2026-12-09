<?php

namespace Tests\Unit;

use App\Models\Assignment;
use App\Models\Badge;
use App\Models\ClassSchedule;
use App\Models\Material;
use App\Models\PointLog;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Fondasi basis data: format id tiap tabel (D-52), relasi antar model (KONVENSI bagian 2),
 * dan aturan hapus berantai (KONVENSI bagian 10, D-21).
 */
class RelasiModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membuat satu data di setiap tabel, saling terhubung, pada 1 Maret 2026.
     *
     * @return array<string, mixed>
     */
    private function buatData(): array
    {
        $this->travelTo(Carbon::parse('2026-03-01 08:00:00'));

        $guru = User::factory()->teacher()->create();
        $siswa = User::factory()->student()->create();
        $kelas = SchoolClass::factory()->for($guru, 'teacher')->create();
        $kelas->students()->attach($siswa);

        $tugas = Assignment::factory()->for($kelas)->create();
        $kiriman = Submission::factory()->for($tugas)->for($siswa, 'student')->create();
        $kuis = Quiz::factory()->for($kelas)->create();
        $soal = QuizQuestion::factory()->for($kuis)->create();
        $pengerjaan = QuizAttempt::factory()->submitted()->for($kuis)->for($siswa, 'student')->create();
        $badge = Badge::factory()->create();
        $siswa->badges()->attach($badge);

        return [
            'guru' => $guru,
            'siswa' => $siswa,
            'kelas' => $kelas,
            'jadwal' => ClassSchedule::factory()->for($kelas)->create(),
            'materi' => Material::factory()->for($kelas)->create(),
            'tugas' => $tugas,
            'kiriman' => $kiriman,
            'kuis' => $kuis,
            'soal' => $soal,
            'pengerjaan' => $pengerjaan,
            'jawaban' => QuizAnswer::factory()->for($pengerjaan)->for($soal)->create(),
            'badge' => $badge,
            'xpTugas' => PointLog::factory()->for($siswa)->for($kelas)->for($kiriman)->create(),
            'xpKuis' => PointLog::factory()->forQuizAttempt()->for($siswa)->for($kelas)->for($pengerjaan)->create(),
        ];
    }

    /** D-52: tabel selain users memakai 10 digit TT YY NNNNNN dengan awalan per tabel */
    public function test_id_setiap_tabel_memakai_awalan_tabel_tahun_dan_nomor_urut(): void
    {
        $d = $this->buatData();

        $this->assertSame(2260001, $d['guru']->id);
        $this->assertSame(3260001, $d['siswa']->id);
        $this->assertSame(1026000001, $d['kelas']->id);
        $this->assertSame(1126000001, $d['jadwal']->id);
        $this->assertSame(1226000001, $d['materi']->id);
        $this->assertSame(2026000001, $d['tugas']->id);
        $this->assertSame(2126000001, $d['kiriman']->id);
        $this->assertSame(3026000001, $d['kuis']->id);
        $this->assertSame(3126000001, $d['soal']->id);
        $this->assertSame(3226000001, $d['pengerjaan']->id);
        $this->assertSame(3326000001, $d['jawaban']->id);
        $this->assertSame(4026000001, $d['badge']->id);
        $this->assertSame(4126000001, $d['xpTugas']->id);
        $this->assertSame(4126000002, $d['xpKuis']->id);
    }

    /** KONVENSI bagian 2: relasi kelas, guru, dan siswa */
    public function test_relasi_kelas_guru_dan_siswa_terhubung(): void
    {
        $d = $this->buatData();
        $kelas = $d['kelas'];

        $this->assertTrue($kelas->teacher->is($d['guru']));
        $this->assertTrue($d['guru']->teaches->contains($kelas));
        $this->assertTrue($kelas->students->contains($d['siswa']));
        $this->assertTrue($d['siswa']->enrollments->contains($kelas));

        $this->assertTrue($kelas->schedules->contains($d['jadwal']));
        $this->assertTrue($kelas->materials->contains($d['materi']));
        $this->assertTrue($kelas->assignments->contains($d['tugas']));
        $this->assertTrue($kelas->quizzes->contains($d['kuis']));
        $this->assertCount(2, $kelas->pointLogs);

        $this->assertTrue($d['jadwal']->schoolClass->is($kelas));
        $this->assertTrue($d['materi']->schoolClass->is($kelas));
        $this->assertTrue($d['tugas']->schoolClass->is($kelas));
        $this->assertTrue($d['kuis']->schoolClass->is($kelas));
    }

    /** KONVENSI bagian 2: relasi tugas, kiriman, kuis, dan gamifikasi */
    public function test_relasi_tugas_kuis_dan_gamifikasi_terhubung(): void
    {
        $d = $this->buatData();
        $siswa = $d['siswa'];

        $this->assertTrue($d['tugas']->submissions->contains($d['kiriman']));
        $this->assertTrue($d['kiriman']->assignment->is($d['tugas']));
        $this->assertTrue($d['kiriman']->student->is($siswa));
        $this->assertTrue($d['kiriman']->pointLog->is($d['xpTugas']));

        $this->assertTrue($d['kuis']->questions->contains($d['soal']));
        $this->assertTrue($d['kuis']->attempts->contains($d['pengerjaan']));
        $this->assertTrue($d['soal']->quiz->is($d['kuis']));
        $this->assertTrue($d['soal']->answers->contains($d['jawaban']));
        $this->assertTrue($d['pengerjaan']->quiz->is($d['kuis']));
        $this->assertTrue($d['pengerjaan']->student->is($siswa));
        $this->assertTrue($d['pengerjaan']->answers->contains($d['jawaban']));
        $this->assertTrue($d['pengerjaan']->pointLog->is($d['xpKuis']));
        $this->assertTrue($d['jawaban']->quizAttempt->is($d['pengerjaan']));
        $this->assertTrue($d['jawaban']->quizQuestion->is($d['soal']));

        $this->assertTrue($siswa->submissions->contains($d['kiriman']));
        $this->assertTrue($siswa->attempts->contains($d['pengerjaan']));
        $this->assertTrue($siswa->badges->contains($d['badge']));
        $this->assertTrue($d['badge']->users->contains($siswa));
        $this->assertCount(2, $siswa->pointLogs);

        $this->assertTrue($d['xpTugas']->user->is($siswa));
        $this->assertTrue($d['xpTugas']->schoolClass->is($d['kelas']));
        $this->assertTrue($d['xpTugas']->submission->is($d['kiriman']));
        $this->assertNull($d['xpTugas']->quizAttempt);
        $this->assertTrue($d['xpKuis']->quizAttempt->is($d['pengerjaan']));
        $this->assertNull($d['xpKuis']->submission);
    }

    /** KONVENSI bagian 10: menghapus kelas ikut menghapus seluruh isinya (cascade) */
    public function test_menghapus_kelas_menghapus_seluruh_isinya(): void
    {
        $d = $this->buatData();

        $d['kelas']->delete();

        $this->assertDatabaseCount('class_student', 0);
        $this->assertDatabaseCount('class_schedules', 0);
        $this->assertDatabaseCount('materials', 0);
        $this->assertDatabaseCount('assignments', 0);
        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('quizzes', 0);
        $this->assertDatabaseCount('quiz_questions', 0);
        $this->assertDatabaseCount('quiz_attempts', 0);
        $this->assertDatabaseCount('quiz_answers', 0);
        $this->assertDatabaseCount('point_logs', 0);
        $this->assertDatabaseHas('users', ['id' => $d['siswa']->id]);
    }

    /** D-21: guru yang masih mengampu kelas tidak bisa dihapus (restrict) */
    public function test_guru_yang_masih_mengampu_kelas_tidak_bisa_dihapus(): void
    {
        $d = $this->buatData();

        $this->expectException(QueryException::class);

        $d['guru']->delete();
    }
}

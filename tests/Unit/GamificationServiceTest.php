<?php

namespace Tests\Unit;

use App\Models\Assignment;
use App\Models\Badge;
use App\Models\PointLog;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Logika XP, badge, dan leaderboard di GamificationService (FR-40 s.d. FR-47, FR-52).
 */
class GamificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private GamificationService $service;

    private SchoolClass $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(GamificationService::class);
        $this->kelas = SchoolClass::factory()->create();
    }

    /** Kiriman tugas di kelas $this->kelas, dikirim $detikSetelahDeadline detik setelah deadline. */
    private function kiriman(User $siswa, int $detikSetelahDeadline): Submission
    {
        $deadline = Carbon::parse('2026-12-01 23:59:00');
        $tugas = Assignment::factory()->for($this->kelas)->create(['deadline' => $deadline]);

        return Submission::factory()->for($tugas)->for($siswa, 'student')->create([
            'submitted_at' => $deadline->copy()->addSeconds($detikSetelahDeadline),
        ]);
    }

    /** Pengerjaan kuis yang sudah dikirim dengan skor tertentu. */
    private function pengerjaan(User $siswa, int $skor, ?SchoolClass $kelas = null, int $passingScore = 70): QuizAttempt
    {
        $quiz = Quiz::factory()->for($kelas ?? $this->kelas)->create(['passing_score' => $passingScore]);

        return QuizAttempt::factory()->for($quiz)->for($siswa, 'student')->create([
            'score' => $skor,
            'started_at' => now()->subMinutes(5),
            'submitted_at' => now(),
        ]);
    }

    /** FR-40: +10 bila tepat waktu (tepat di detik deadline masih tepat waktu), +3 bila terlambat */
    public function test_xp_tugas_tepat_waktu_dan_terlambat(): void
    {
        $siswa = User::factory()->student()->create();

        $this->assertSame(10, $this->service->awardForSubmission($this->kiriman($siswa, 0))->points);
        $this->assertSame(3, $this->service->awardForSubmission($this->kiriman($siswa, 1))->points);
        $this->assertSame(13, $siswa->fresh()?->total_points);
    }

    /** FR-40 (D-03 revisi): makin awal dikumpulkan, makin besar XP-nya; tepat di deadline tetap +10 */
    public function test_xp_tugas_makin_awal_makin_besar(): void
    {
        $dibuat = Carbon::parse('2026-12-01 08:00:00');
        $deadline = $dibuat->copy()->addDays(10);

        $this->travelTo($dibuat);
        $tugas = Assignment::factory()->for($this->kelas)->create(['deadline' => $deadline]);
        $this->travelBack();

        $xp = [];
        foreach ([$dibuat, $dibuat->copy()->addDays(5), $deadline] as $waktuKirim) {
            $siswa = User::factory()->student()->create();   // satu siswa hanya boleh satu kiriman per tugas
            $kiriman = Submission::factory()->for($tugas)->for($siswa, 'student')->create(['submitted_at' => $waktuKirim]);
            $xp[] = $this->service->awardForSubmission($kiriman)->points;
        }

        $this->assertSame([20, 15, 10], $xp);
    }

    /** FR-41: XP satu kiriman atau satu pengerjaan kuis hanya dicatat sekali */
    public function test_xp_satu_sumber_hanya_dicatat_sekali(): void
    {
        $siswa = User::factory()->student()->create();
        $kiriman = $this->kiriman($siswa, 0);
        $pengerjaan = $this->pengerjaan($siswa, 0);

        $this->assertTrue($this->service->awardForSubmission($kiriman)->is($this->service->awardForSubmission($kiriman)));
        $this->assertNotNull($this->service->awardForQuizAttempt($pengerjaan));
        $this->assertNull($this->service->awardForQuizAttempt($pengerjaan));

        $this->assertDatabaseCount('point_logs', 2);
        $this->assertSame(20, $siswa->fresh()?->total_points);
    }

    /** FR-41: berkas diganti, XP dihitung ulang dari waktu kiriman terakhir */
    public function test_xp_dihitung_ulang_saat_berkas_diganti(): void
    {
        $dibuat = Carbon::parse('2026-12-01 08:00:00');
        $this->travelTo($dibuat);
        $tugas = Assignment::factory()->for($this->kelas)->create(['deadline' => $dibuat->copy()->addDays(10)]);
        $siswa = User::factory()->student()->create();
        $kiriman = Submission::factory()->for($tugas)->for($siswa, 'student')->create(['submitted_at' => $dibuat]);
        $this->assertSame(20, $this->service->awardForSubmission($kiriman)->points);

        $kiriman->update(['submitted_at' => $dibuat->copy()->addDays(9)]);

        $this->assertSame(11, $this->service->awardForSubmission($kiriman)->points);
        $this->assertDatabaseCount('point_logs', 1);
        $this->assertSame(11, $siswa->fresh()?->total_points);
    }

    /** FR-42: XP kuis +10 berapa pun skornya */
    public function test_xp_kuis_tidak_bergantung_skor(): void
    {
        $siswa = User::factory()->student()->create();

        $log = $this->service->awardForQuizAttempt($this->pengerjaan($siswa, 0));

        $this->assertSame(10, $log?->points);
        $this->assertSame($this->kelas->id, $log?->class_id);
    }

    /** FR-43: setelah sumber XP dihapus, total XP dihitung ulang dari point_logs */
    public function test_total_xp_dihitung_ulang_setelah_data_dihapus(): void
    {
        $siswa = User::factory()->student()->create();
        $kiriman = $this->kiriman($siswa, 0);
        $this->service->awardForSubmission($kiriman);
        $this->service->awardForSubmission($this->kiriman($siswa, 60));

        $kiriman->delete();
        $this->service->recalculateTotals([$siswa->id]);

        $this->assertSame(3, $siswa->fresh()?->total_points);
    }

    /** FR-44: badge total XP dan jumlah tugas tepat waktu diberikan saat syaratnya terpenuhi */
    public function test_badge_xp_dan_tugas_tepat_waktu(): void
    {
        $siswa = User::factory()->student()->create();
        $badgeXp = Badge::factory()->create(['trigger_type' => Badge::TRIGGER_XP_THRESHOLD, 'requirement_value' => 10]);
        $badgeTepat = Badge::factory()->create(['trigger_type' => Badge::TRIGGER_ON_TIME_COUNT, 'requirement_value' => 2]);

        $this->service->awardForSubmission($this->kiriman($siswa, 0));
        $this->assertTrue($siswa->hasBadge($badgeXp));
        $this->assertFalse($siswa->hasBadge($badgeTepat));

        $this->service->awardForSubmission($this->kiriman($siswa, 120));
        $this->assertFalse($siswa->hasBadge($badgeTepat));

        $this->service->awardForSubmission($this->kiriman($siswa, 0));
        $this->assertTrue($siswa->hasBadge($badgeTepat));
    }

    /** FR-44: badge lulus kuis dan nilai sempurna */
    public function test_badge_lulus_kuis_dan_nilai_sempurna(): void
    {
        $lulus = Badge::factory()->create(['trigger_type' => Badge::TRIGGER_QUIZ_PASSED]);
        $sempurna = Badge::factory()->create(['trigger_type' => Badge::TRIGGER_PERFECT_QUIZ]);

        $siswaA = User::factory()->student()->create();
        $this->service->awardForQuizAttempt($this->pengerjaan($siswaA, 70, passingScore: 70));
        $this->assertTrue($siswaA->hasBadge($lulus));
        $this->assertFalse($siswaA->hasBadge($sempurna));

        $siswaB = User::factory()->student()->create();
        $this->service->awardForQuizAttempt($this->pengerjaan($siswaB, 100));
        $this->assertTrue($siswaB->hasBadge($lulus));
        $this->assertTrue($siswaB->hasBadge($sempurna));

        $siswaC = User::factory()->student()->create();
        $this->service->awardForQuizAttempt($this->pengerjaan($siswaC, 60, passingScore: 70));
        $this->assertFalse($siswaC->hasBadge($lulus));
    }

    /** FR-44, D-14: quiz_improved butuh minimal 1 kuis sebelumnya di kelas yang sama dan skor di atas rata-rata */
    public function test_badge_skor_meningkat(): void
    {
        $badge = Badge::factory()->create(['trigger_type' => Badge::TRIGGER_QUIZ_IMPROVED]);
        $siswa = User::factory()->student()->create();

        $this->travelTo(Carbon::parse('2026-12-01 08:00:00'));
        $this->service->awardForQuizAttempt($this->pengerjaan($siswa, 60));
        $this->assertFalse($siswa->hasBadge($badge), 'Kuis pertama tidak bisa mendapat badge ini');

        $this->travelTo(Carbon::parse('2026-12-02 08:00:00'));
        $this->service->awardForQuizAttempt($this->pengerjaan($siswa, 90, SchoolClass::factory()->create()));
        $this->assertFalse($siswa->hasBadge($badge), 'Kuis di kelas lain tidak dihitung');

        $this->travelTo(Carbon::parse('2026-12-03 08:00:00'));
        $this->service->awardForQuizAttempt($this->pengerjaan($siswa, 60));
        $this->assertFalse($siswa->hasBadge($badge), 'Skor sama dengan rata-rata belum cukup');

        $this->travelTo(Carbon::parse('2026-12-04 08:00:00'));
        $this->service->awardForQuizAttempt($this->pengerjaan($siswa, 61));
        $this->assertTrue($siswa->hasBadge($badge));
    }

    /** D-14: pengerjaan yang selesai otomatis ikut rata-rata, tetapi tidak bisa memicu quiz_improved */
    public function test_pengerjaan_otomatis_tidak_memicu_skor_meningkat(): void
    {
        $badge = Badge::factory()->create(['trigger_type' => Badge::TRIGGER_QUIZ_IMPROVED]);
        $siswa = User::factory()->student()->create();

        $this->travelTo(Carbon::parse('2026-12-01 08:00:00'));
        $this->service->awardForQuizAttempt($this->pengerjaan($siswa, 50));

        $this->travelTo(Carbon::parse('2026-12-02 08:00:00'));
        $this->pengerjaan($siswa, 100);
        $this->service->evaluateBadges($siswa);

        $this->assertFalse($siswa->hasBadge($badge));
    }

    /** FR-45: badge tidak diberikan dua kali dan tidak dicabut walaupun XP berkurang */
    public function test_badge_tidak_ganda_dan_tidak_dicabut(): void
    {
        $badge = Badge::factory()->create(['trigger_type' => Badge::TRIGGER_XP_THRESHOLD, 'requirement_value' => 10]);
        $siswa = User::factory()->student()->create();
        $kiriman = $this->kiriman($siswa, 0);

        $this->service->awardForSubmission($kiriman);
        $this->service->awardForSubmission($this->kiriman($siswa, 0));
        $this->assertDatabaseCount('user_badges', 1);

        PointLog::query()->delete();
        $this->service->recalculateTotal($siswa);
        $this->service->evaluateBadges($siswa);

        $this->assertSame(0, $siswa->fresh()?->total_points);
        $this->assertTrue($siswa->hasBadge($badge));
    }

    /** Membuat siswa terdaftar di kelas dengan XP tertentu di kelas itu. */
    private function siswaDenganXp(string $nama, int $xp, bool $sembunyi = false): User
    {
        $siswa = User::factory()->student()->create(['name' => $nama, 'hide_from_leaderboard' => $sembunyi]);
        $this->kelas->students()->attach($siswa);

        if ($xp > 0) {
            PointLog::factory()->for($siswa, 'user')->for($this->kelas, 'schoolClass')->create(['points' => $xp]);
        }

        return $siswa;
    }

    /** FR-46, D-18, D-35: urut XP kelas lalu nama, XP sama peringkat sama, hanya siswa terdaftar */
    public function test_leaderboard_urut_xp_lalu_nama(): void
    {
        $this->siswaDenganXp('Budi', 10);
        $this->siswaDenganXp('Ani', 10);
        $cici = $this->siswaDenganXp('Cici', 3);
        $this->siswaDenganXp('Dodi', 0);

        // XP dari kelas lain tidak dihitung, dan siswa yang sudah keluar kelas tidak tampil.
        PointLog::factory()->for($cici, 'user')->create(['points' => 50]);
        $keluar = User::factory()->student()->create(['name' => 'Eko']);
        PointLog::factory()->for($keluar, 'user')->for($this->kelas, 'schoolClass')->create(['points' => 99]);

        $rows = $this->service->leaderboard($this->kelas, User::factory()->teacher()->create());

        $this->assertSame(['Ani', 'Budi', 'Cici', 'Dodi'], $rows->pluck('name')->all());
        $this->assertSame([1, 1, 3, 4], $rows->pluck('rank')->all());
        $this->assertSame([10, 10, 3, 0], $rows->pluck('points')->all());
    }

    /** FR-47: siswa melihat 10 besar ditambah peringkatnya sendiri; guru melihat semua */
    public function test_siswa_melihat_sepuluh_besar_dan_peringkatnya(): void
    {
        foreach (range(1, 11) as $i) {
            $this->siswaDenganXp('Siswa '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 100 - $i);
        }
        $saya = $this->siswaDenganXp('Zaki', 1);

        $rowsSiswa = $this->service->leaderboard($this->kelas, $saya);
        $this->assertCount(11, $rowsSiswa);
        $this->assertSame(['rank' => 12, 'name' => 'Zaki', 'points' => 1, 'is_me' => true], $rowsSiswa->last());

        $this->assertCount(12, $this->service->leaderboard($this->kelas, User::factory()->admin()->create()));
    }

    /** FR-52: siswa lain melihat "Siswa (disembunyikan)"; dirinya sendiri dan guru melihat nama asli */
    public function test_nama_yang_disembunyikan(): void
    {
        $tersembunyi = $this->siswaDenganXp('Rahasia', 5, sembunyi: true);
        $lain = $this->siswaDenganXp('Terbuka', 1);

        $this->assertSame('Siswa (disembunyikan)', $this->service->leaderboard($this->kelas, $lain)->first()['name'] ?? null);
        $this->assertSame('Rahasia', $this->service->leaderboard($this->kelas, $tersembunyi)->first()['name'] ?? null);
        $this->assertSame('Rahasia', $this->service->leaderboard($this->kelas, User::factory()->teacher()->create())->first()['name'] ?? null);
    }
}

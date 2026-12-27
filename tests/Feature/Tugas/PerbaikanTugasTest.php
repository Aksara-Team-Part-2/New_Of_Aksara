<?php

namespace Tests\Feature\Tugas;

use App\Models\Assignment;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use App\Services\GamificationService;
use App\Services\MonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Perbaikan bug tugas: siswa baru, deadline, XP, dan pesan validasi (FR-17, FR-43).
 */
class PerbaikanTugasTest extends TestCase
{
    use RefreshDatabase;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-20 08:00:00');
        $this->class = SchoolClass::factory()->create();
    }

    public function test_tugas_sebelum_siswa_masuk_kelas_tidak_dihitung(): void
    {
        $old = User::factory()->create();
        $this->class->students()->attach($old);
        Assignment::factory()->for($this->class)->count(2)->create(['deadline' => now()->addDay()]);
        $this->travel(3)->days();
        $new = User::factory()->create();
        $this->class->students()->attach($new);

        $monitoring = app(MonitoringService::class);

        $this->assertSame([$old->id], $monitoring->studentsNeedingAttention($this->class)->pluck('id')->all());
        $this->assertSame(0, $monitoring->recap($this->class)->firstWhere('student.id', $new->id)['missing']);
    }

    public function test_deadline_yang_sudah_lewat_ditolak(): void
    {
        $this->actingAs($this->class->teacher)
            ->post(route('teacher.classes.assignments.store', $this->class), ['title' => 'Tugas', 'deadline' => '2026-12-19T08:00'])
            ->assertSessionHasErrors(['deadline' => 'Deadline harus setelah waktu sekarang.']);
    }

    public function test_tugas_lama_bisa_diubah_tetapi_deadline_tidak_bisa_dimundurkan(): void
    {
        $assignment = Assignment::factory()->for($this->class)->create(['deadline' => '2026-12-19 10:00:00']);
        $this->actingAs($this->class->teacher);

        $this->put(route('teacher.assignments.update', $assignment), ['title' => 'Judul baru', 'deadline' => '2026-12-19T10:00'])
            ->assertSessionHasNoErrors();
        $this->put(route('teacher.assignments.update', $assignment), ['title' => 'Judul baru', 'deadline' => '2026-12-18T10:00'])
            ->assertSessionHasErrors('deadline');
    }

    public function test_xp_dihitung_ulang_saat_deadline_diperpanjang(): void
    {
        $assignment = Assignment::factory()->for($this->class)->create(['deadline' => now()->addHour()]);
        $this->travel(2)->hours();
        $submission = Submission::factory()->for($assignment)->create(['submitted_at' => now()]);
        app(GamificationService::class)->awardForSubmission($submission);
        $this->assertSame((int) config('aksara.xp.late'), $submission->student->refresh()->total_points);

        $this->actingAs($this->class->teacher)
            ->put(route('teacher.assignments.update', $assignment), ['title' => 'Tugas', 'deadline' => '2026-12-25T08:00']);

        $this->assertGreaterThanOrEqual((int) config('aksara.xp.on_time'), $submission->student->refresh()->total_points);
    }

    public function test_pesan_berkas_terlalu_besar_dan_isian_terlalu_panjang(): void
    {
        $this->actingAs($this->class->teacher)
            ->post(route('teacher.classes.materials.store', $this->class), [
                'title' => str_repeat('a', 500),
                'file' => UploadedFile::fake()->create('besar.pdf', 20000, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'title' => 'Judul maksimal 150 karakter.',
                'file' => 'Berkas materi maksimal 10240 KB.',
            ]);
    }
}

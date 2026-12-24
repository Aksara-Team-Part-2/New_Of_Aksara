<?php

namespace Tests\Feature\Tugas;

use App\Models\Assignment;
use App\Models\PointLog;
use App\Models\Submission;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * Siswa mengumpulkan tugas (FR-18 s.d. FR-22, FR-40, FR-41).
 */
class KumpulTugasTest extends TestCase
{
    use RefreshDatabase;

    private Assignment $assignment;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('aksara.uploads.disk'));
        $this->assignment = Assignment::factory()->create(['deadline' => now()->addDay()]);
        $this->student = User::factory()->create();
        $this->assignment->schoolClass->students()->attach($this->student);
        $this->actingAs($this->student);
    }

    private function upload(string $name = 'jawaban.pdf', int $size = 100): TestResponse
    {
        return $this->post(route('student.assignments.submissions.store', $this->assignment), [
            'file' => UploadedFile::fake()->create($name, $size),
        ]);
    }

    /** FR-18, FR-21, FR-41: kumpul lalu ganti berkas; XP dicatat sekali, dihitung ulang, dan berkas lama dihapus */
    public function test_siswa_mengumpulkan_dan_mengganti_berkas(): void
    {
        $this->get(route('student.classes.assignments.index', $this->assignment->class_id))->assertOk()->assertSee('Belum dikumpulkan');
        $this->upload()->assertSessionHasNoErrors();
        $first = Submission::query()->firstOrFail()->file_path;

        $this->travel(12)->hours();
        $this->upload('baru.pdf');
        $submission = Submission::query()->firstOrFail();

        $this->assertSame(1, Submission::query()->count());
        $this->assertSame(1, PointLog::query()->count());
        $this->assertSame(15, PointLog::query()->firstOrFail()->points);
        $this->assertTrue($submission->submitted_at->isSameSecond(now()));
        Storage::disk(config('aksara.uploads.disk'))->assertMissing($first);
        Storage::disk(config('aksara.uploads.disk'))->assertExists($submission->file_path);
        $this->get(route('student.assignments.show', $this->assignment))->assertOk()->assertSee('Tepat waktu')->assertSee('XP dihitung ulang menjadi');
    }

    /** FR-18, FR-20: kiriman pertama setelah deadline diterima dan ditandai Terlambat */
    public function test_kiriman_setelah_deadline_ditandai_terlambat(): void
    {
        $this->travelTo($this->assignment->deadline->copy()->addSecond());
        $this->upload()->assertSessionHasNoErrors();

        $this->assertTrue(Submission::query()->firstOrFail()->isLate());
        $this->assertSame((int) config('aksara.xp.late'), $this->student->refresh()->total_points);
        $this->upload()->assertForbidden();
    }

    /** FR-19: jenis atau ukuran berkas di luar ketentuan ditolak */
    public function test_berkas_jawaban_tidak_valid_ditolak(): void
    {
        $this->upload('a.zip')->assertSessionHasErrors('file');
        $this->upload('a.pdf', 5121)->assertSessionHasErrors('file');
        $this->assertSame(0, Submission::query()->count());
    }

    /** FR-22, FR-43: kiriman yang belum dinilai bisa dihapus dan XP-nya hilang */
    public function test_siswa_menghapus_kiriman(): void
    {
        $this->upload();
        $submission = Submission::query()->firstOrFail();

        $this->delete(route('student.submissions.destroy', $submission))->assertSessionHas('success');

        $this->assertModelMissing($submission);
        $this->assertSame(0, $this->student->refresh()->total_points);
        Storage::disk(config('aksara.uploads.disk'))->assertMissing($submission->file_path);
    }

    /** D-30: kiriman yang sudah dinilai tidak bisa diganti atau dihapus */
    public function test_kiriman_dinilai_terkunci(): void
    {
        $submission = Submission::factory()->graded()->for($this->assignment)->for($this->student, 'student')->create();

        $this->upload()->assertForbidden();
        $this->delete(route('student.submissions.destroy', $submission))->assertForbidden();
    }

    /** NFR-03: siswa di luar kelas tidak bisa mengumpulkan atau menghapus milik orang lain */
    public function test_siswa_lain_ditolak(): void
    {
        $submission = Submission::factory()->for($this->assignment)->for($this->student, 'student')->create();
        $classmate = User::factory()->create();
        $this->assignment->schoolClass->students()->attach($classmate);

        $this->actingAs($classmate)->delete(route('student.submissions.destroy', $submission))->assertForbidden();
        $this->actingAs(User::factory()->create());
        $this->upload()->assertForbidden();
    }

    /** NFR-05: bila pencatatan XP gagal, kiriman dan berkas tidak tersimpan */
    public function test_gagal_mencatat_xp_membatalkan_kiriman(): void
    {
        $this->mock(GamificationService::class)->shouldReceive('awardForSubmission')->andThrow(new RuntimeException('gagal'));

        $this->upload()->assertStatus(500);

        $this->assertSame(0, Submission::query()->count());
        $this->assertSame([], Storage::disk(config('aksara.uploads.disk'))->allFiles());
    }
}

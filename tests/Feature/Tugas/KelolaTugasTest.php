<?php

namespace Tests\Feature\Tugas;

use App\Models\Assignment;
use App\Models\PointLog;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Guru mengelola tugas dan menilai kiriman (FR-17, FR-23, FR-24, FR-43).
 */
class KelolaTugasTest extends TestCase
{
    use RefreshDatabase;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('aksara.uploads.disk'));
        $this->class = SchoolClass::factory()->create();
    }

    /** FR-17: guru membuat, melihat, dan mengubah tugas */
    public function test_guru_dapat_membuat_dan_mengubah_tugas(): void
    {
        $this->actingAs($this->class->teacher);
        $this->get(route('teacher.classes.assignments.create', $this->class))->assertOk();
        $this->post(route('teacher.classes.assignments.store', $this->class), ['title' => 'Tugas 1', 'deadline' => '2027-01-05T10:00'])
            ->assertSessionHasNoErrors();

        $assignment = Assignment::query()->firstOrFail();
        $this->get(route('teacher.classes.assignments.index', $this->class))->assertOk()->assertSee('Tugas 1');
        $this->get(route('teacher.assignments.show', $assignment))->assertOk();
        $this->get(route('teacher.assignments.edit', $assignment))->assertOk()->assertSee('2027-01-05T10:00');
        $this->put(route('teacher.assignments.update', $assignment), ['title' => 'Tugas A', 'deadline' => '2027-01-06T10:00']);

        $this->assertSame('Tugas A', $assignment->refresh()->title);
    }

    /** FR-17: isian tugas tidak valid ditolak */
    public function test_isian_tugas_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->class->teacher)
            ->post(route('teacher.classes.assignments.store', $this->class), ['title' => '', 'deadline' => 'besok-lusa'])
            ->assertSessionHasErrors(['title', 'deadline']);
    }

    /** FR-43, FR-15: menghapus tugas menghapus XP dan folder kirimannya */
    public function test_hapus_tugas_menghitung_ulang_xp(): void
    {
        $assignment = Assignment::factory()->for($this->class)->create();
        $path = "classes/{$this->class->id}/assignments/{$assignment->id}/submissions/a.pdf";
        Storage::disk(config('aksara.uploads.disk'))->put($path, 'isi');
        $submission = Submission::factory()->for($assignment)->create(['file_path' => $path]);
        app(GamificationService::class)->awardForSubmission($submission);

        $this->actingAs($this->class->teacher)->delete(route('teacher.assignments.destroy', $assignment));

        $this->assertSame(0, PointLog::query()->count());
        $this->assertSame(0, $submission->student->refresh()->total_points);
        Storage::disk(config('aksara.uploads.disk'))->assertMissing($path);
    }

    /** FR-23: guru mengunduh kiriman serta memberi dan mengubah nilai */
    public function test_guru_dapat_mengunduh_dan_menilai(): void
    {
        $assignment = Assignment::factory()->for($this->class)->create();
        $submission = Submission::factory()->for($assignment)->create();
        $this->class->students()->attach([$submission->student_id, User::factory()->create()->id]);
        Storage::disk(config('aksara.uploads.disk'))->put($submission->file_path, 'isi');
        $this->actingAs($this->class->teacher);

        $this->get(route('teacher.assignments.submissions.index', $assignment))->assertOk()->assertSee('Belum mengumpulkan');
        $this->get(route('teacher.submissions.download', $submission))->assertDownload();
        $this->patch(route('teacher.submissions.grade', $submission), ['grade' => 80, 'feedback' => 'Bagus']);
        $this->patch(route('teacher.submissions.grade', $submission), ['grade' => 90, 'feedback' => 'Lebih bagus']);

        $this->assertSame(90, $submission->refresh()->grade);
    }

    /** FR-24: nilai di luar 0-100 ditolak */
    public function test_nilai_di_luar_rentang_ditolak(): void
    {
        $submission = Submission::factory()->for(Assignment::factory()->for($this->class))->create();

        $this->actingAs($this->class->teacher)
            ->patch(route('teacher.submissions.grade', $submission), ['grade' => 101])
            ->assertSessionHasErrors('grade');
    }

    /** NFR-03: guru lain tidak bisa menilai atau menghapus tugas */
    public function test_guru_lain_ditolak(): void
    {
        $submission = Submission::factory()->for(Assignment::factory()->for($this->class))->create();
        $this->actingAs(User::factory()->teacher()->create());

        $this->patch(route('teacher.submissions.grade', $submission), ['grade' => 50])->assertForbidden();
        $this->delete(route('teacher.assignments.destroy', $submission->assignment))->assertForbidden();
    }
}

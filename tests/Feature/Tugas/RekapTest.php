<?php

namespace Tests\Feature\Tugas;

use App\Exports\RecapExport;
use App\Models\Assignment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use App\Services\MonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/**
 * Rekap, rapor, dan siswa perlu perhatian (FR-25, FR-26, FR-53 s.d. FR-55).
 */
class RekapTest extends TestCase
{
    use RefreshDatabase;

    private SchoolClass $class;

    private User $rajin;

    private User $tertinggal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = SchoolClass::factory()->create();
        $this->rajin = User::factory()->create(['name' => 'Ani']);
        $this->tertinggal = User::factory()->create(['name' => '=Budi']);
        // Siswa sudah di kelas sebelum tugasnya ditutup.
        $this->class->students()->attach([$this->rajin->id, $this->tertinggal->id], ['created_at' => now()->subMonths(2)]);

        [$first] = Assignment::factory()->count(2)->for($this->class)->pastDeadline()->create()->all();
        foreach ($this->class->assignments as $assignment) {
            Submission::factory()->for($assignment)->for($this->rajin, 'student')
                ->create(['grade' => 80, 'submitted_at' => now()->subDays(2)]);
        }
        Submission::factory()->for($first)->for($this->tertinggal, 'student')->create(['submitted_at' => now()]);

        $quiz = Quiz::factory()->for($this->class)->create();
        QuizAttempt::factory()->for($quiz)->for($this->rajin, 'student')->submitted()->create(['score' => 90]);
    }

    /** FR-53, FR-54: terlambat ditambah tidak mengumpulkan mencapai batas */
    public function test_daftar_siswa_perlu_perhatian(): void
    {
        $students = app(MonitoringService::class)->studentsNeedingAttention($this->class);

        $this->assertSame([$this->tertinggal->id], $students->pluck('id')->all());
        $this->actingAs($this->class->teacher)
            ->get(route('teacher.classes.needs-attention', $this->class))->assertOk()->assertSee('=Budi')->assertDontSee('>Ani<', false);
    }

    /** FR-54: tugas di luar rentang 30 hari tidak dihitung */
    public function test_tugas_lama_tidak_dihitung(): void
    {
        $this->travel((int) config('aksara.attention.window_days') + 2)->days();

        $this->assertCount(0, app(MonitoringService::class)->studentsNeedingAttention($this->class));
    }

    /** FR-25, FR-26: rekap guru dan rapor siswa */
    public function test_rekap_dan_rapor(): void
    {
        $this->actingAs($this->class->teacher)
            ->get(route('teacher.classes.recap', $this->class))->assertOk()->assertSee('Ani')->assertSee('90');

        $this->actingAs($this->rajin)->get(route('student.grades.report'))->assertOk()->assertSee('80')->assertSee('90');
        $this->get(route('student.dashboard'))->assertOk()->assertSee('Pencapaian');
    }

    /** FR-55: ekspor Excel, dengan teks yang mirip rumus diamankan */
    public function test_ekspor_rekap_excel(): void
    {
        Excel::fake();
        $this->actingAs($this->class->teacher)->get(route('teacher.classes.recap.export', $this->class))->assertOk();

        Excel::assertDownloaded('rekap-'.str($this->class->name)->slug().'.xlsx', function (RecapExport $export) {
            $names = array_column($export->array(), 0);

            return $names === ['Nama', "'=Budi", 'Ani'];
        });
    }

    /** NFR-03: guru lain tidak bisa melihat rekap */
    public function test_guru_lain_ditolak(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('teacher.classes.recap.export', $this->class))->assertForbidden();
    }
}

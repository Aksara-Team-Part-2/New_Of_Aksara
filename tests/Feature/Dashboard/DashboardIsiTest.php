<?php

namespace Tests\Feature\Dashboard;

use App\Models\Assignment;
use App\Models\Badge;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use App\Services\MonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardIsiTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private SchoolClass $schoolClass;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->student()->create();
        $this->schoolClass = SchoolClass::factory()->create(['name' => 'X IPA 1 - Fisika']);
        $this->schoolClass->students()->attach($this->student);
    }

    public function test_siswa_melihat_tugas_yang_belum_dikumpulkan_beserta_xp_nya(): void
    {
        $this->freezeTime();
        Assignment::factory()->for($this->schoolClass)->create(['title' => 'Laporan gaya', 'deadline' => now()->addWeek()]);
        $done = Assignment::factory()->for($this->schoolClass)->create(['title' => 'Sudah selesai']);
        Submission::factory()->for($done)->create(['student_id' => $this->student->id]);
        Assignment::factory()->create(['title' => 'Tugas kelas lain']);

        $this->actingAs($this->student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Laporan gaya')
            ->assertSee('Dikumpulkan sekarang dapat 20 XP')
            ->assertDontSee('Sudah selesai')
            ->assertDontSee('Tugas kelas lain');
    }

    public function test_siswa_diberi_tahu_jumlah_tugas_yang_lewat_deadline(): void
    {
        Assignment::factory()->for($this->schoolClass)->pastDeadline()->create();

        $this->actingAs($this->student)->get(route('student.dashboard'))
            ->assertSee('1 tugas sudah lewat deadline')
            ->assertSee('Tidak ada tugas yang menunggu.');
    }

    public function test_siswa_hanya_melihat_kuis_yang_masih_bisa_dikerjakan(): void
    {
        $open = Quiz::factory()->for($this->schoolClass)->create(['title' => 'Kuis terbuka']);
        QuizQuestion::factory()->for($open)->create();
        Quiz::factory()->for($this->schoolClass)->create(['title' => 'Kuis tanpa soal']);

        $expired = Quiz::factory()->for($this->schoolClass)->create(['title' => 'Kuis habis waktu']);
        QuizQuestion::factory()->for($expired)->create();
        QuizAttempt::factory()->for($expired)->create([
            'student_id' => $this->student->id,
            'started_at' => now()->subDay(),
            'submitted_at' => null,
        ]);

        $this->actingAs($this->student)->get(route('student.dashboard'))
            ->assertSee('Kuis terbuka')
            ->assertDontSee('Kuis tanpa soal')
            ->assertDontSee('Kuis habis waktu');
    }

    public function test_siswa_melihat_badge_terbaru_dan_sisa_xp_ke_badge_berikutnya(): void
    {
        $this->student->forceFill(['total_points' => 30])->save();
        $this->student->badges()->attach(Badge::factory()->create(['name' => 'Kuis tuntas']));
        Badge::factory()->create(['name' => 'Pengumpul XP', 'trigger_type' => Badge::TRIGGER_XP_THRESHOLD, 'requirement_value' => 100]);

        $this->actingAs($this->student)->get(route('student.dashboard'))
            ->assertSee('Kuis tuntas')
            ->assertSee('70 XP lagi untuk badge Pengumpul XP.');
    }

    public function test_guru_melihat_kiriman_yang_belum_dinilai_di_kelasnya_saja(): void
    {
        $assignment = Assignment::factory()->for($this->schoolClass)->create(['title' => 'Laporan gaya']);
        Submission::factory()->for($assignment)->create(['student_id' => $this->student->id]);
        $graded = User::factory()->student()->create();
        $this->schoolClass->students()->attach($graded);
        Submission::factory()->for($assignment)->graded()->create(['student_id' => $graded->id]);
        $other = Submission::factory()->create();

        $this->actingAs($this->schoolClass->teacher)->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertViewHas('ungradedCount', 1)
            ->assertSee($this->student->name)
            ->assertSee('2 dari 2 siswa')
            ->assertDontSee($other->student->name)
            ->assertDontSee('Siswa yang perlu perhatian');
    }

    public function test_guru_melihat_siswa_yang_perlu_perhatian(): void
    {
        $this->mock(MonitoringService::class)
            ->shouldReceive('studentsNeedingAttention')
            ->andReturn(collect([$this->student]));

        $this->actingAs($this->schoolClass->teacher)->get(route('teacher.dashboard'))
            ->assertSee('Siswa yang perlu perhatian')
            ->assertSee($this->student->name);
    }

    public function test_admin_melihat_jumlah_akun_kelas_dan_badge(): void
    {
        User::factory()->student()->create();
        Badge::factory()->create(['name' => 'Kuis tuntas']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('studentCount', 2)
            ->assertViewHas('teacherCount', 1)
            ->assertViewHas('classCount', 1)
            ->assertSee('1 siswa belum masuk kelas mana pun.')
            ->assertSee('X IPA 1 - Fisika')
            ->assertSee('Kuis tuntas');
    }

    public function test_landing_page_menampilkan_xp_dari_config(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-base="10"', false)
            ->assertSee('data-bonus="10"', false)
            ->assertSee('data-late="3"', false);
    }

    public function test_tautan_navbar_menuju_bagian_yang_ada(): void
    {
        $html = (string) $this->get(route('home'))->assertOk()->getContent();

        foreach (['xp', 'alur', 'akun'] as $section) {
            $this->assertStringContainsString('href="#'.$section.'"', $html);
            $this->assertStringContainsString('id="'.$section.'"', $html);
        }
    }
}
